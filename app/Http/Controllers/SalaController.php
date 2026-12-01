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
            ->withCount(['datas as proximas' => fn ($q) => $q->where('data', '>=', today()->toDateString())
                ->where(fn ($q) => $q->whereNull('st_cancelamento')->orWhere('st_cancelamento', '!=', 'SIM'))])
            ->when($request->filled('bloco'), fn ($q) => $q->where('localizacao', $request->bloco))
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

        return view('salas.show', compact('sala', 'proximas', 'usoAno'));
    }

    public function edit(Sala $sala)
    {
        return view('salas.form', compact('sala'));
    }

    public function update(Request $request, Sala $sala)
    {
        $sala->update($this->validar($request));

        return redirect()->route('salas.show', $sala)->with('ok', 'Sala atualizada.');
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
