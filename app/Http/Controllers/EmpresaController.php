<?php

namespace App\Http\Controllers;

use App\Models\Empresa;
use App\Models\EmpresaModalidade;
use App\Models\Modalidade;
use App\Models\Reserva;
use App\Models\Setor;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EmpresaController extends Controller
{
    public function index(Request $request)
    {
        $filtro = $request->query('filtro', 'ativas');

        $empresas = Empresa::query()
            ->withCount('usuarios')
            ->with(['contratos' => fn ($q) => $q->whereNull('data_termino')->with('modalidade')])
            ->when($request->filled('q'), function ($q) use ($request) {
                $t = '%'.$request->q.'%';
                $q->where(fn ($q) => $q->where('nome_fantasia', 'like', $t)->orWhere('razao_social', 'like', $t)->orWhere('cnpj', 'like', $t));
            })
            ->when($filtro === 'ativas', fn ($q) => $q->where('st_ativo', 1))
            ->when($filtro === 'residentes', fn ($q) => $q->whereHas('contratos', fn ($c) => $c->whereNull('data_termino')))
            ->when($filtro === 'pendencias', fn ($q) => $q->where('st_pendencia', 1))
            ->when($filtro === 'inativas', fn ($q) => $q->where('st_ativo', 0))
            ->orderBy('nome_fantasia')
            ->paginate(30)->withQueryString();

        return view('empresas.index', compact('empresas', 'filtro'));
    }

    public function create()
    {
        return view('empresas.form', ['empresa' => new Empresa(['st_ativo' => 1, 'estado' => 'SP'])]);
    }

    public function store(Request $request)
    {
        $empresa = Empresa::create($this->validar($request));

        return redirect()->route('empresas.show', $empresa)->with('ok', 'Empresa cadastrada.');
    }

    public function show(Empresa $empresa)
    {
        $empresa->load(['setores', 'contratos.modalidade', 'usuarios' => fn ($q) => $q->orderBy('nome')->limit(50)->with('funcao')]);
        $reservas = Reserva::with('sala')->withMax('datas', 'data')
            ->where('empresa_id', $empresa->id)->orderByDesc('id')->limit(10)->get();
        $totalReservas = Reserva::where('empresa_id', $empresa->id)->count();
        $modalidades = Modalidade::orderBy('modalidade')->pluck('modalidade', 'id');
        $impressao = auth()->user()->pode('impressoes') ? \App\Models\Impressao::uso($empresa->id, today()) : null;

        return view('empresas.show', compact('empresa', 'reservas', 'totalReservas', 'modalidades', 'impressao'));
    }

    public function edit(Empresa $empresa)
    {
        return view('empresas.form', compact('empresa'));
    }

    public function update(Request $request, Empresa $empresa)
    {
        $empresa->update($this->validar($request, $empresa));

        return redirect()->route('empresas.show', $empresa)->with('ok', 'Empresa atualizada.');
    }

    public function destroy(Empresa $empresa)
    {
        // Excluir apagaria em cascata reservas, eventos e setores; o sistema só desativa.
        $empresa->update(['st_ativo' => 0]);

        return redirect()->route('empresas.show', $empresa)->with('ok', 'Empresa desativada. O histórico foi mantido.');
    }

    public function adicionarSetor(Request $request, Empresa $empresa)
    {
        $v = $request->validate(['setor' => 'required|string|max:255']);
        $empresa->setores()->create($v + ['created' => today()->toDateString()]);

        return back()->with('ok', 'Setor adicionado.');
    }

    public function removerSetor(Empresa $empresa, Setor $setor)
    {
        abort_unless($setor->empresa_id === $empresa->id, 404);
        $setor->delete();

        return back()->with('ok', 'Setor removido.');
    }

    public function adicionarContrato(Request $request, Empresa $empresa)
    {
        $v = $request->validate([
            'modalidade_id' => 'required|exists:modalidades,id',
            'data_inicio' => 'required|date',
            'data_termino' => 'nullable|date|after_or_equal:data_inicio',
            'dia_vencimento' => 'required|integer|min:0|max:31',
            'tipo_pagamento' => 'nullable|in:pre-pago,pos-pago',
        ]);
        $v['tipo_pagamento'] ??= '';
        $empresa->contratos()->create($v);

        return back()->with('ok', 'Modalidade registrada.');
    }

    public function removerContrato(Empresa $empresa, EmpresaModalidade $contrato)
    {
        abort_unless($contrato->empresa_id === $empresa->id, 404);
        $contrato->delete();

        return back()->with('ok', 'Modalidade removida.');
    }

    private function validar(Request $request, ?Empresa $empresa = null): array
    {
        $v = $request->validate([
            'cnpj' => ['nullable', 'string', 'max:45', Rule::unique('empresas', 'cnpj')->ignore($empresa)],
            'razao_social' => 'required|string|max:255',
            'nome_fantasia' => 'nullable|string|max:255',
            'atividade_principal' => 'nullable|string|max:255',
            'telefone' => 'nullable|string|max:45',
            'email' => 'nullable|email|max:100',
            'cep' => 'nullable|string|max:45',
            'logradouro' => 'nullable|string|max:255',
            'numero' => 'nullable|string|max:45',
            'complemento' => 'nullable|string|max:45',
            'bairro' => 'nullable|string|max:45',
            'municipio' => 'nullable|string|max:45',
            'estado' => 'nullable|string|max:45',
        ]);
        $v['st_ativo'] = $request->boolean('st_ativo') ? 1 : 0;
        $v['st_pendencia'] = $request->boolean('st_pendencia') ? 1 : 0;

        return $v;
    }
}
