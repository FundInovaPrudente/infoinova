<?php

namespace App\Http\Controllers;

use App\Models\DataAgenda;
use App\Models\Sala;
use App\Support\Agenda;
use Illuminate\Http\Request;

class SalaController extends Controller
{
    public function index(Request $request)
    {
        $salas = Sala::query()
            ->with('bloqueio')
            ->withCount(['datas as proximas' => fn ($q) => $q->where('data', '>=', today()->toDateString())
                ->where(fn ($q) => $q->whereNull('st_cancelamento')->orWhere('st_cancelamento', '!=', 'SIM'))])
            ->when($request->filled('bloco'), fn ($q) => $q->where('localizacao', $request->bloco))
            ->when($request->query('situacao') === 'desabilitadas', fn ($q) => $q->whereIn('id', array_intersect(Sala::idsIndisponiveis(), Sala::idsReservaveis())))
            ->orderBy('localizacao')->orderBy('nome')->get();
        $blocos = Sala::whereNotNull('localizacao')->distinct()->orderBy('localizacao')->pluck('localizacao');

        return view('salas.index', compact('salas', 'blocos'));
    }

    public function create()
    {
        return view('salas.form', ['sala' => new Sala(['st_disponibilidade' => true, 'iluminacao' => 'fria'])]);
    }

    public function store(Request $request)
    {
        $sala = Sala::create($this->validar($request));

        return redirect()->route('salas.show', $sala)->with('ok', 'Sala cadastrada.');
    }

    public function show(Sala $sala)
    {
        $proximas = Agenda::periodo(today(), today()->addDays(30), $sala->id)->where('cancelada', false);
        $usoAno = DataAgenda::where('sala_id', $sala->id)->whereYear('data', now()->year)
            ->where(fn ($q) => $q->whereNull('st_cancelamento')->orWhere('st_cancelamento', '!=', 'SIM'))->count();

        $futuras = $this->datasFuturas($sala);

        return view('salas.show', compact('sala', 'proximas', 'usoAno', 'futuras'));
    }

    public function edit(Sala $sala)
    {
        return view('salas.form', compact('sala'));
    }

    public function update(Request $request, Sala $sala)
    {
        $dados = $this->validar($request);
        $mudou = (bool) $sala->st_disponibilidade !== (bool) $dados['st_disponibilidade'];
        $sala->update($dados);
        if ($mudou) {
            $this->aplicarDisponibilidade($sala, (bool) $dados['st_disponibilidade']);
        }

        return redirect()->route('salas.show', $sala)->with('ok', 'Sala atualizada.');
    }

    /** Habilita ou desabilita a sala para reserva (com motivo e previsão opcionais). */
    public function disponibilidade(Request $request, Sala $sala)
    {
        abort_unless($sala->reservavel, 422, 'Esta sala não é oferecida para reserva.');
        $v = $request->validate([
            'disponivel' => 'required|boolean',
            'motivo' => 'nullable|string|max:255',
            'previsao' => 'nullable|date|after_or_equal:today',
        ], ['previsao.after_or_equal' => 'A previsão de volta não pode ser no passado.']);

        $this->aplicarDisponibilidade($sala, (bool) $v['disponivel'], $v['motivo'] ?? null, $v['previsao'] ?? null);

        if ($v['disponivel']) {
            return back()->with('ok', "{$sala->nome} está disponível para reserva de novo.");
        }
        $futuras = $this->datasFuturas($sala);
        $aviso = match (true) {
            $futuras === 0 => '',
            $futuras === 1 => ' Ela já tem 1 data reservada daqui para frente, que continua na agenda e aparece com aviso nas reservas.',
            default => " Ela já tem {$futuras} datas reservadas daqui para frente, que continuam na agenda e aparecem com aviso nas reservas.",
        };

        return back()->with('ok', "{$sala->nome} foi desabilitada: não aceita novas reservas.".$aviso);
    }

    private function aplicarDisponibilidade(Sala $sala, bool $disponivel, ?string $motivo = null, ?string $previsao = null): void
    {
        $sala->update(['st_disponibilidade' => $disponivel]);
        if ($disponivel) {
            $sala->bloqueio()->delete();
        } else {
            $sala->bloqueio()->updateOrCreate([], [
                'motivo' => $motivo, 'previsao' => $previsao,
                'created_by' => auth()->user()?->nome, 'created_at' => now(),
            ]);
        }
        Sala::limparCache();
    }

    private function datasFuturas(Sala $sala): int
    {
        return DataAgenda::where('sala_id', $sala->id)->where('data', '>=', today()->toDateString())
            ->where(fn ($q) => $q->whereNull('st_cancelamento')->orWhere('st_cancelamento', '!=', 'SIM'))->count();
    }

    public function destroy(Sala $sala)
    {
        if ($sala->datas()->exists()) {
            return back()->with('erro', 'Esta sala tem reservas registradas. Marque-a como indisponível em vez de excluir.');
        }
        $sala->delete();

        return redirect()->route('salas.index')->with('ok', 'Sala excluída.');
    }

    private function validar(Request $request): array
    {
        $v = $request->validate([
            'nome' => 'required|string|max:45',
            'localizacao' => 'nullable|string|max:45',
            'capacidade' => 'nullable|integer|min:0',
            'valor_hora' => 'nullable|string|max:255',
            'valor_periodo' => 'nullable|string|max:255',
            'iluminacao' => 'nullable|string|max:45',
            'qtd_cadeiras' => 'nullable|integer|min:0',
            'qtd_mesas' => 'nullable|integer|min:0',
            'qtd_computadores' => 'nullable|integer|min:0',
            'qtd_caixa_som' => 'nullable|integer|min:0',
            'observacoes' => 'nullable|string|max:255',
        ]);
        foreach (['cadeira_apoio', 'climatizacao', 'frigobar', 'projetor', 'st_disponibilidade'] as $c) {
            $v[$c] = $request->boolean($c);
        }

        return $v;
    }
}
