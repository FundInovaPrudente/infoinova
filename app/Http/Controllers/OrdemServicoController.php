<?php

namespace App\Http\Controllers;

use App\Models\OrdemServico;
use App\Models\OsSetor;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrdemServicoController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'abertas');

        $ordens = OrdemServico::with(['setor', 'solicitante', 'responsavel'])
            ->when($status === 'abertas', fn ($q) => $q->whereIn('status', ['aguardando', 'em_andamento']))
            ->when(in_array($status, ['concluida', 'cancelada']), fn ($q) => $q->where('status', $status))
            ->when($request->filled('setor'), fn ($q) => $q->where('os_setor_id', $request->integer('setor')))
            ->orderByRaw("case when status = 'aguardando' then 0 when status = 'em_andamento' then 1 else 2 end")
            ->orderByDesc('created')
            ->paginate(30)->withQueryString();

        return view('os.index', [
            'ordens' => $ordens,
            'status' => $status,
            'setores' => OsSetor::orderBy('setor')->pluck('setor', 'id'),
        ]);
    }

    public function create()
    {
        return view('os.form', ['os' => new OrdemServico(['status' => 'aguardando']), 'setores' => OsSetor::orderBy('setor')->pluck('setor', 'id')]);
    }

    public function store(Request $request)
    {
        $v = $request->validate([
            'descricao_breve' => 'required|string|max:45',
            'descricao_detalhada' => 'required|string',
            'os_setor_id' => 'required|exists:os_setores,id',
            'data_entrega' => 'nullable|date',
        ]);
        $os = OrdemServico::create($v + ['status' => 'aguardando', 'solicitante_id' => auth()->id()]);

        return redirect()->route('ordens-servico.show', $os)->with('ok', 'Ordem de serviço aberta.');
    }

    public function show(OrdemServico $os)
    {
        $os->load(['setor.responsaveis', 'solicitante', 'responsavel', 'andamentos.responsavel']);

        return view('os.show', compact('os'));
    }

    public function edit(OrdemServico $os)
    {
        return view('os.form', ['os' => $os, 'setores' => OsSetor::orderBy('setor')->pluck('setor', 'id')]);
    }

    public function update(Request $request, OrdemServico $os)
    {
        $v = $request->validate([
            'descricao_breve' => 'required|string|max:45',
            'descricao_detalhada' => 'required|string',
            'os_setor_id' => 'required|exists:os_setores,id',
            'data_entrega' => 'nullable|date',
        ]);
        $os->update($v);

        return redirect()->route('ordens-servico.show', $os)->with('ok', 'Ordem de serviço atualizada.');
    }

    public function destroy(OrdemServico $os)
    {
        $os->delete();

        return redirect()->route('ordens-servico.index')->with('ok', 'Ordem de serviço excluída.');
    }

    /** Registra um andamento: muda status, responsável e deixa o histórico em os_descricoes. */
    public function andamento(Request $request, OrdemServico $os)
    {
        $v = $request->validate([
            'status' => ['required', Rule::in(array_keys(config('infoinova.os_status')))],
            'texto' => 'required|string',
            'responsavel_id' => 'nullable|exists:usuarios,id',
        ], ['texto.required' => 'Descreva o que foi feito.']);

        $responsavel = $v['responsavel_id'] ?? $os->responsavel_id ?? auth()->id();
        $os->andamentos()->create(['responsavel_id' => auth()->id(), 'status' => $v['status'], 'texto' => $v['texto']]);
        $os->update([
            'status' => $v['status'],
            'responsavel_id' => $responsavel,
            'descricao_final' => $v['status'] === 'concluida' ? $v['texto'] : $os->descricao_final,
        ]);

        return back()->with('ok', 'Andamento registrado.');
    }
}
