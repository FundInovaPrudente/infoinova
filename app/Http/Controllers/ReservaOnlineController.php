<?php

namespace App\Http\Controllers;

use App\Models\Espaco;
use App\Models\ReservaOnline;
use App\Support\ReservaOnlineServico;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/** Painel da equipe para acompanhar e confirmar as reservas feitas online. */
class ReservaOnlineController extends Controller
{
    public function index(Request $request)
    {
        ReservaOnline::expirarVencidas();
        $status = $request->query('status', 'em_analise');
        $contagem = ReservaOnline::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $reservas = ReservaOnline::with(['espaco', 'itens.espaco', 'usuario', 'empresa', 'datas', 'sala'])
            ->when($status !== 'todas', fn ($q) => $q->where('status', $status))
            ->when($request->filled('q'), function ($q) use ($request) {
                $t = '%'.$request->q.'%';
                $q->where(fn ($q) => $q->where('codigo', 'like', $t)->orWhere('tematica', 'like', $t)->orWhere('contato_nome', 'like', $t)
                    ->orWhereHas('usuario', fn ($u) => $u->where('nome', 'like', $t)));
            })
            ->orderByRaw("case status when 'em_analise' then 0 when 'pre_reserva' then 1 else 2 end")
            ->latest()->paginate(25)->withQueryString();

        return view('reservas-online.index', compact('reservas', 'status', 'contagem'));
    }

    public function show(ReservaOnline $reservaOnline)
    {
        ReservaOnline::expirarVencidas();
        $reservaOnline->refresh()->load(['espaco', 'usuario.funcao', 'empresa', 'datas', 'sala', 'reserva', 'itens.espaco', 'itens.sala']);

        return view('reservas-online.show', ['ro' => $reservaOnline]);
    }

    public function confirmar(ReservaOnline $reservaOnline)
    {
        try {
            $reserva = ReservaOnlineServico::confirmar($reservaOnline);
        } catch (ValidationException $e) {
            return back()->with('erro', collect($e->errors())->flatten()->first());
        }

        $n = $reservaOnline->itens()->count();

        return back()->with('ok', $n > 1 ? "Pagamento confirmado. Os $n espaços já estão na agenda." : "Pagamento confirmado. A reserva #{$reserva->id} já está na agenda.");
    }

    public function cancelar(Request $request, ReservaOnline $reservaOnline)
    {
        $v = $request->validate(['motivo' => 'required|string|max:255'], ['motivo.required' => 'Informe o motivo do cancelamento.']);
        if (! $reservaOnline->ativa) {
            return back()->with('erro', 'Esta reserva já foi '.mb_strtolower($reservaOnline->status_label).'. Reservas confirmadas são canceladas pela tela de Reservas.');
        }
        $reservaOnline->update([
            'status' => 'cancelada', 'cancelada_em' => now(), 'cancelada_por' => $request->user()->nome,
            'motivo_cancelamento' => $v['motivo'], 'expira_em' => null,
        ]);

        return back()->with('ok', 'Reserva cancelada e horário liberado.');
    }

    /** A equipe troca a opção de um espaço (ex.: cliente esqueceu de pedir o fotógrafo). */
    public function alterarOpcao(Request $request, ReservaOnline $reservaOnline, \App\Models\ReservaOnlineItem $item)
    {
        $v = $request->validate(['opcao' => 'required|string|max:40', 'qtd_fotos' => 'nullable|integer|min:1|max:5000']);
        try {
            ReservaOnlineServico::alterarOpcao($reservaOnline, $item, $v['opcao'], $v['qtd_fotos'] ?? null, equipe: true);
        } catch (ValidationException $e) {
            return back()->with('erro', collect($e->errors())->flatten()->first());
        }

        return back()->with('ok', 'Opção alterada. Novo total: '.\App\Support\Formata::moeda((float) $reservaOnline->fresh()->valor_total).'. Se o cliente já pagou, combine a diferença com ele.');
    }

    public function comprovante(ReservaOnline $reservaOnline)
    {
        abort_unless($reservaOnline->comprovante && Storage::disk('local')->exists($reservaOnline->comprovante), 404);

        return Storage::disk('local')->response($reservaOnline->comprovante);
    }

    // ----- catálogo de espaços (fotos, textos e preços) -----

    public function espacos()
    {
        return view('reservas-online.espacos', ['espacos' => Espaco::orderBy('ordem')->get()]);
    }

    public function editarEspaco(Espaco $espaco)
    {
        $salas = \App\Models\Sala::orderBy('nome')->pluck('nome', 'id');

        return view('reservas-online.espaco-form', compact('espaco', 'salas'));
    }

    public function atualizarEspaco(Request $request, Espaco $espaco)
    {
        $v = $request->validate([
            'nome' => 'required|string|max:255',
            'descricao' => 'nullable|string|max:2000',
            'capacidade' => 'nullable|string|max:255',
            'cobranca' => 'required|in:periodo,hora',
            'valor' => 'required|string|max:20',
            'observacao_preco' => 'nullable|string|max:1000',
            'salas' => 'required|array|min:1',
            'salas.*' => 'integer|exists:salas,id',
            'motivo_sem_reserva' => 'nullable|string|max:255',
            'ordem' => 'nullable|integer|min:0',
            'fotos_novas' => 'nullable|array|max:6',
            'fotos_novas.*' => 'image|max:4096',
            'remover_fotos' => 'nullable|array',
        ], ['salas.required' => 'Escolha ao menos uma sala da agenda para este espaço.']);

        $fotos = collect($espaco->fotos ?? [])->reject(fn ($f) => in_array($f, $v['remover_fotos'] ?? []));
        foreach ($request->file('fotos_novas', []) as $arq) {
            $fotos->push($arq->store('espacos', 'public'));
        }

        $espaco->update([
            'nome' => $v['nome'],
            'descricao' => $v['descricao'] ?? null,
            'capacidade' => $v['capacidade'] ?? null,
            'cobranca' => $v['cobranca'],
            'valor' => \App\Support\Formata::numero($v['valor']),
            'observacao_preco' => $v['observacao_preco'] ?? null,
            'salas' => array_map('intval', $v['salas']),
            'motivo_sem_reserva' => $v['motivo_sem_reserva'] ?? null,
            'ordem' => $v['ordem'] ?? $espaco->ordem,
            'fotos' => $fotos->values()->all(),
            'reserva_online' => $request->boolean('reserva_online'),
            'ativo' => $request->boolean('ativo'),
        ]);

        return redirect()->route('reservas-online.espacos')->with('ok', 'Espaço atualizado.');
    }
}
