<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Espaco;
use App\Models\ReservaOnline;
use App\Support\Pix;
use App\Support\ReservaOnlineServico;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Área de reserva de espaços: usada por todos, inclusive Visitante e Empresa. */
class ReservarController extends Controller
{
    public function catalogo()
    {
        return view('portal.catalogo', ['espacos' => Espaco::visiveis()->get()]);
    }

    public function espaco(Espaco $espaco)
    {
        abort_unless($espaco->ativo, 404);
        $usuario = auth()->user();

        return view('portal.espaco', [
            'espaco' => $espaco,
            'usuario' => $usuario,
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
            $salaId = ReservaOnlineServico::escolherSala($espaco, $datas);
            $unidades = $datas->sum('unidades');
            $usuario = $request->user();

            $ro = ReservaOnline::create([
                'codigo' => ReservaOnline::novoCodigo(),
                'usuario_id' => $usuario->id,
                'empresa_id' => $usuario->empresa_id,
                'espaco_id' => $espaco->id,
                'sala_id' => $salaId,
                'status' => 'pre_reserva',
                'tematica' => $v['tematica'],
                'qtd_participantes' => $v['qtd_participantes'] ?? null,
                'observacoes' => $v['observacoes'] ?? null,
                'contato_nome' => $v['contato_nome'],
                'contato_telefone' => $v['contato_telefone'],
                'valor_unitario' => $espaco->valor,
                'unidades' => $unidades,
                'valor_total' => round($unidades * (float) $espaco->valor, 2),
                'expira_em' => now()->addHours(config('infoinova.reserva_online.prazo_horas')),
            ]);
            foreach ($datas as $d) {
                $ro->datas()->create(collect($d)->except('unidades')->all());
            }

            return $ro;
        });

        return redirect()->route('reservar.show', $ro)->with('ok', 'Pré-reserva feita! O horário fica guardado enquanto você faz o pagamento.');
    }

    public function minhas(Request $request)
    {
        ReservaOnline::expirarVencidas();
        $reservas = ReservaOnline::with(['espaco', 'datas'])
            ->where('usuario_id', $request->user()->id)
            ->latest()->paginate(20);

        return view('portal.minhas', compact('reservas'));
    }

    public function show(Request $request, ReservaOnline $reservaOnline)
    {
        $this->autorizar($request, $reservaOnline);
        ReservaOnline::expirarVencidas();
        $reservaOnline->refresh()->load(['espaco', 'datas', 'sala']);
        $pix = $reservaOnline->status === 'pre_reserva' ? Pix::copiaECola((float) $reservaOnline->valor_total, $reservaOnline->codigo) : null;

        return view('portal.show', ['ro' => $reservaOnline, 'pix' => $pix]);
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
