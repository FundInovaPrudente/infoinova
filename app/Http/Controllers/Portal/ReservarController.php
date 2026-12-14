<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Espaco;
use App\Models\ReservaOnline;
use App\Models\ReservaOnlineItem;
use App\Support\Pix;
use App\Support\ReservaOnlineServico;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/** Área de reserva de espaços: usada por todos, inclusive Visitante e Empresa. */
class ReservarController extends Controller
{
    public function catalogo()
    {
        $pedidoAberto = null;
        if (auth()->check()) {
            ReservaOnline::expirarVencidas();
            $pedidoAberto = ReservaOnline::with('itens.espaco')->where('usuario_id', auth()->id())
                ->where('status', 'pre_reserva')->latest()->first();
        }

        return view('portal.catalogo', ['espacos' => Espaco::visiveis()->get(), 'pedidoAberto' => $pedidoAberto]);
    }

    public function espaco(Espaco $espaco)
    {
        abort_unless($espaco->ativo, 404);
        $usuario = auth()->user();
        $pedidoAberto = null;
        if ($usuario) {
            ReservaOnline::expirarVencidas();
            $pedidoAberto = ReservaOnline::with(['itens.espaco', 'datas'])
                ->where('usuario_id', $usuario->id)->where('status', 'pre_reserva')->latest()->first();
        }

        return view('portal.espaco', [
            'espaco' => $espaco,
            'usuario' => $usuario,
            'pedidoAberto' => $pedidoAberto,
            'periodos' => collect(config('infoinova.periodos'))->map(fn ($p, $k) => $p + ['unidades' => ReservaOnlineServico::UNIDADES_PERIODO[$k]]),
        ]);
    }

    public function disponibilidade(Request $request, Espaco $espaco)
    {
        $data = $request->query('data');
        abort_unless($data && strtotime($data), 422);
        ReservaOnline::expirarVencidas();

        return response()->json(ReservaOnlineServico::agendaDoDia($espaco, Carbon::parse($data)->toDateString()));
    }

    public function store(Request $request, Espaco $espaco)
    {
        abort_unless($espaco->podeReservar(), 403, 'Este espaço não está disponível para reserva online.');
        $max = config('infoinova.reserva_online.max_datas');
        $v = $request->validate([
            'tematica' => 'required|string|max:255',
            'qtd_participantes' => 'nullable|integer|min:1|max:5000',
            'contato_nome' => 'required|string|max:255',
            'contato_telefone' => 'required|string|max:45',
            'observacoes' => 'nullable|string|max:1000',
            'datas' => "required|array|min:1|max:$max",
            'opcao' => 'nullable|string|max:40',
            'qtd_fotos' => 'nullable|integer|min:1|max:5000',
            'termo' => 'accepted',
        ], [
            'tematica.required' => 'Conte o nome ou o tema do evento.',
            'termo.accepted' => 'É preciso aceitar a declaração de responsabilidade.',
            'datas.max' => "No máximo $max datas por reserva.",
        ]);

        ReservaOnline::expirarVencidas();
        $datas = ReservaOnlineServico::normalizarDatas($espaco, $v['datas']);

        $ro = DB::transaction(function () use ($espaco, $datas, $v, $request) {
            // trava os espaços para duas pessoas não pegarem o mesmo horário ao mesmo tempo
            Espaco::whereKey($espaco->id)->lockForUpdate()->first();
            // com fotógrafo: o cliente sempre reserva o mínimo de fotos (o resto é acertado na recepção)
            $item = ReservaOnlineServico::montarItem($espaco, $datas, $v['opcao'] ?? null, null);
            $usuario = $request->user();

            $ro = ReservaOnline::create([
                'codigo' => ReservaOnline::novoCodigo(),
                'usuario_id' => $usuario->id,
                'empresa_id' => $usuario->empresa_id,
                'espaco_id' => $espaco->id,
                'sala_id' => $item['sala_id'],
                'status' => 'pre_reserva',
                'tematica' => $v['tematica'],
                'qtd_participantes' => $v['qtd_participantes'] ?? null,
                'observacoes' => $v['observacoes'] ?? null,
                'contato_nome' => $v['contato_nome'],
                'contato_telefone' => $v['contato_telefone'],
                'valor_unitario' => $item['valor_unitario'],
                'unidades' => $item['unidades'],
                'valor_total' => $item['valor_total'],
                'expira_em' => now()->addHours(config('infoinova.reserva_online.prazo_horas')),
            ]);
            $ro->itens()->create($item);
            foreach ($datas as $d) {
                $ro->datas()->create(collect($d)->except('unidades')->all());
            }

            return $ro;
        });

        return redirect()->route('reservar.show', $ro)->with('ok', 'Pré-reserva feita! O horário fica guardado enquanto você faz o pagamento.')->with('novo_pedido', true);
    }

    public function minhas(Request $request)
    {
        ReservaOnline::expirarVencidas();
        $reservas = ReservaOnline::with(['espaco', 'itens.espaco', 'datas'])
            ->where('usuario_id', $request->user()->id)
            ->latest()->paginate(20);

        return view('portal.minhas', compact('reservas'));
    }

    public function show(Request $request, ReservaOnline $reservaOnline)
    {
        $this->autorizar($request, $reservaOnline);
        ReservaOnline::expirarVencidas();
        $reservaOnline->refresh()->load(['espaco', 'datas', 'itens.espaco', 'itens.sala']);
        $pix = $reservaOnline->status === 'pre_reserva' ? Pix::copiaECola((float) $reservaOnline->valor_total, $reservaOnline->codigo) : null;
        $sugestoes = $reservaOnline->editavel && $reservaOnline->usuario_id === $request->user()->id
            ? ReservaOnlineServico::sugestoes($reservaOnline) : collect();

        return view('portal.show', ['ro' => $reservaOnline, 'pix' => $pix, 'sugestoes' => $sugestoes]);
    }

    /** Carrinho: soma mais um espaço ao pedido, com as mesmas datas e horários. */
    public function adicionarItem(Request $request, ReservaOnline $reservaOnline)
    {
        abort_unless($reservaOnline->usuario_id === $request->user()->id, 403);
        $v = $request->validate(['espaco' => 'required|exists:espacos,slug']);
        ReservaOnline::expirarVencidas();
        $espaco = Espaco::where('slug', $v['espaco'])->firstOrFail();
        try {
            $item = ReservaOnlineServico::adicionarItem($reservaOnline, $espaco);
        } catch (ValidationException $e) {
            return redirect()->route('reservar.show', $reservaOnline)->with('erro', collect($e->errors())->flatten()->first());
        }

        return redirect()->route('reservar.show', $reservaOnline)
            ->with('ok', $espaco->nome.' adicionado ao pedido (+ '.\App\Support\Formata::moeda((float) $item->valor_total).'). O Pix já foi atualizado com o novo total.');
    }

    /** Troca a opção de um espaço do pedido (ex.: FotoLab com ou sem fotógrafo) sem refazer a reserva. */
    public function alterarOpcao(Request $request, ReservaOnline $reservaOnline, ReservaOnlineItem $item)
    {
        abort_unless($reservaOnline->usuario_id === $request->user()->id, 403);
        $v = $request->validate(['opcao' => 'required|string|max:40', 'qtd_fotos' => 'nullable|integer|min:1|max:5000']);
        try {
            ReservaOnlineServico::alterarOpcao($reservaOnline, $item, $v['opcao'], null);
        } catch (ValidationException $e) {
            return back()->with('erro', collect($e->errors())->flatten()->first());
        }

        return back()->with('ok', 'Opção atualizada. O Pix já está com o novo total.');
    }

    public function removerItem(Request $request, ReservaOnline $reservaOnline, ReservaOnlineItem $item)
    {
        abort_unless($reservaOnline->usuario_id === $request->user()->id, 403);
        try {
            ReservaOnlineServico::removerItem($reservaOnline, $item);
        } catch (ValidationException $e) {
            return back()->with('erro', collect($e->errors())->flatten()->first());
        }

        return back()->with('ok', ($item->espaco?->nome ?? 'Espaço').' removido do pedido.');
    }

    public function enviarComprovante(Request $request, ReservaOnline $reservaOnline)
    {
        $this->autorizar($request, $reservaOnline);
        ReservaOnline::expirarVencidas();
        $reservaOnline->refresh();
        if (! in_array($reservaOnline->status, ['pre_reserva', 'em_analise'])) {
            return back()->with('erro', 'Esta reserva não aceita mais comprovante ('.$reservaOnline->status_label.').');
        }
        $request->validate(['comprovante' => 'required|file|max:5120|mimes:pdf,jpg,jpeg,png,webp'], [
            'comprovante.required' => 'Escolha o arquivo do comprovante.',
            'comprovante.mimes' => 'Envie o comprovante em PDF ou imagem (JPG, PNG).',
        ]);
        $reservaOnline->apagarComprovante();
        $caminho = $request->file('comprovante')->storeAs('comprovantes', $reservaOnline->codigo.'_'.time().'.'.strtolower($request->file('comprovante')->getClientOriginalExtension()), 'local');
        $reservaOnline->update([
            'comprovante' => $caminho,
            'comprovante_em' => now(),
            'status' => 'em_analise',
            'expira_em' => null,
        ]);

        return back()->with('ok', 'Comprovante enviado! Assim que a equipe conferir o pagamento, sua reserva entra na agenda.');
    }

    public function verComprovante(Request $request, ReservaOnline $reservaOnline)
    {
        $this->autorizar($request, $reservaOnline);
        abort_unless($reservaOnline->comprovante && Storage::disk('local')->exists($reservaOnline->comprovante), 404);

        return Storage::disk('local')->response($reservaOnline->comprovante);
    }

    public function cancelar(Request $request, ReservaOnline $reservaOnline)
    {
        $this->autorizar($request, $reservaOnline);
        if (! $reservaOnline->ativa) {
            return back()->with('erro', 'Só dá para cancelar reservas que ainda não foram confirmadas. Para cancelar uma confirmada, fale com a equipe.');
        }
        $reservaOnline->update([
            'status' => 'cancelada', 'cancelada_em' => now(),
            'cancelada_por' => $request->user()->nome, 'motivo_cancelamento' => 'Cancelada pelo solicitante',
            'expira_em' => null,
        ]);

        return back()->with('ok', 'Reserva cancelada. O horário foi liberado.');
    }

    private function autorizar(Request $request, ReservaOnline $ro): void
    {
        $u = $request->user();
        abort_unless($ro->usuario_id === $u->id || $u->pode('reservas_online'), 403);
    }
}
