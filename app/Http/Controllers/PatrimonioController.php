<?php

namespace App\Http\Controllers;

use App\Models\PatrimonioItem;
use App\Models\Sala;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Patrimônio: materiais de consumo de cada sala e seu estado de conservação. */
class PatrimonioController extends Controller
{
    public function index(Request $request)
    {
        $visao = $request->query('visao') === 'materiais' ? 'materiais' : 'salas';
        $estados = PatrimonioItem::estados();
        $totaisEstado = PatrimonioItem::selectRaw('estado, sum(quantidade) as total')->groupBy('estado')->pluck('total', 'estado');

        if ($visao === 'salas') {
            $porSala = PatrimonioItem::selectRaw('sala_id, estado, count(*) as itens, sum(quantidade) as total')
                ->groupBy('sala_id', 'estado')->get()->groupBy('sala_id');
            $salas = Sala::orderBy('localizacao')->orderBy('nome')->get()->map(fn ($s) => (object) [
                'sala' => $s,
                'itens' => (int) ($porSala[$s->id] ?? collect())->sum('itens'),
                'total' => (int) ($porSala[$s->id] ?? collect())->sum('total'),
                'atencao' => (int) ($porSala[$s->id] ?? collect())->whereIn('estado', ['ruim', 'inservivel'])->sum('total'),
                'por_estado' => ($porSala[$s->id] ?? collect())->pluck('total', 'estado'),
            ]);

            return view('patrimonio.index', compact('visao', 'estados', 'totaisEstado', 'salas'));
        }

        $itens = PatrimonioItem::with('sala')
            ->when($request->filled('q'), fn ($q) => $q->where('titulo', 'like', '%'.$request->q.'%'))
            ->when($request->filled('estado'), fn ($q) => $q->where('estado', $request->estado))
            ->when($request->filled('sala'), fn ($q) => $q->where('sala_id', $request->integer('sala')))
            ->orderBy('titulo')->paginate(40)->withQueryString();
        $salasLista = Sala::orderBy('nome')->pluck('nome', 'id');

        return view('patrimonio.index', compact('visao', 'estados', 'totaisEstado', 'itens', 'salasLista'));
    }

    public function sala(Request $request, Sala $sala)
    {
        $itens = PatrimonioItem::where('sala_id', $sala->id)
            ->when($request->filled('estado'), fn ($q) => $q->where('estado', $request->estado))
            ->orderBy('titulo')->get();
        $resumo = PatrimonioItem::where('sala_id', $sala->id)->selectRaw('estado, sum(quantidade) as total')->groupBy('estado')->pluck('total', 'estado');

        return view('patrimonio.sala', [
            'sala' => $sala,
            'itens' => $itens,
            'resumo' => $resumo,
            'estados' => PatrimonioItem::estados(),
            'salas' => Sala::orderBy('nome')->pluck('nome', 'id'),
        ]);
    }

    public function create(Request $request)
    {
        return view('patrimonio.form', [
            'item' => new PatrimonioItem(['sala_id' => $request->integer('sala') ?: null, 'estado' => 'bom', 'quantidade' => 1]),
            'salas' => Sala::orderBy('nome')->pluck('nome', 'id'),
            'estados' => PatrimonioItem::estados(),
        ]);
    }

    public function store(Request $request)
    {
        $item = PatrimonioItem::create($this->validar($request));
        $destino = $request->input('voltar') === 'sala' ? route('patrimonio.sala', $item->sala_id) : route('patrimonio.create', ['sala' => $item->sala_id]);

        return redirect($destino)->with('ok', "“{$item->titulo}” cadastrado em {$item->sala->nome}.");
    }

    public function edit(PatrimonioItem $item)
    {
        return view('patrimonio.form', [
            'item' => $item,
            'salas' => Sala::orderBy('nome')->pluck('nome', 'id'),
            'estados' => PatrimonioItem::estados(),
        ]);
    }

    public function update(Request $request, PatrimonioItem $item)
    {
        $item->update($this->validar($request));

        return redirect()->route('patrimonio.sala', $item->sala_id)->with('ok', "“{$item->titulo}” atualizado.");
    }

    /** Troca rápida do estado de conservação, direto na lista da sala. */
    public function estado(Request $request, PatrimonioItem $item)
    {
        $v = $request->validate(['estado' => ['required', Rule::in(array_keys(PatrimonioItem::estados()))]]);
        $item->update($v);

        return back()->with('ok', "“{$item->titulo}” agora está como {$item->estado_label}.");
    }

    public function destroy(PatrimonioItem $item)
    {
        $sala = $item->sala_id;
        $item->delete();

        return redirect()->route('patrimonio.sala', $sala)->with('ok', "“{$item->titulo}” removido.");
    }

    private function validar(Request $request): array
    {
        $request->merge(['quantidade' => $request->input('quantidade') ?: 1]);

        return $request->validate([
            'titulo' => 'required|string|max:255',
            'estado' => ['required', Rule::in(array_keys(PatrimonioItem::estados()))],
            'sala_id' => 'required|exists:salas,id',
            'quantidade' => 'nullable|integer|min:1|max:100000',
            'observacao' => 'nullable|string|max:255',
        ], [
            'titulo.required' => 'Informe o nome do material.',
            'sala_id.required' => 'Escolha a sala.',
            'estado.required' => 'Escolha o estado de conservação.',
        ]);
    }
}
