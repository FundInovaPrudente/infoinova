<?php

namespace App\Http\Controllers;

use App\Models\Vistoria;
use Illuminate\Http\Request;

class VistoriaController extends Controller
{
    public function index(Request $request)
    {
        $vistorias = Vistoria::with(['usuario', 'anterior'])
            ->when($request->filled('mes'), fn ($q) => $q->where('data', 'like', $request->mes.'%'))
            ->orderByDesc('data')->orderByDesc('horario_inicio')
            ->paginate(30)->withQueryString();

        return view('vistorias.index', compact('vistorias'));
    }

    public function create()
    {
        $ultima = Vistoria::orderByDesc('data')->orderByDesc('id')->first();

        return view('vistorias.form', ['vistoria' => new Vistoria([
            'data' => today(),
            'horario_inicio' => '07:00',
            'horario_termino' => '19:00',
            'usuario_id' => auth()->id(),
            'usuario_anterior_id' => $ultima?->usuario_id,
        ])]);
    }

    public function store(Request $request)
    {
        $vistoria = Vistoria::create($this->validar($request));

        return redirect()->route('vistorias.show', $vistoria)->with('ok', 'Vistoria registrada.');
    }

    public function show(Vistoria $vistoria)
    {
        return view('vistorias.show', ['vistoria' => $vistoria->load(['usuario', 'anterior'])]);
    }

    public function edit(Vistoria $vistoria)
    {
        return view('vistorias.form', ['vistoria' => $vistoria->load(['usuario', 'anterior'])]);
    }

    public function update(Request $request, Vistoria $vistoria)
    {
        $vistoria->update($this->validar($request));

        return redirect()->route('vistorias.show', $vistoria)->with('ok', 'Vistoria atualizada.');
    }

    public function destroy(Vistoria $vistoria)
    {
        $vistoria->delete();

        return redirect()->route('vistorias.index')->with('ok', 'Vistoria excluída.');
    }

    private function validar(Request $request): array
    {
        return $request->validate([
            'data' => 'required|date',
            'horario_inicio' => 'required|date_format:H:i',
            'horario_termino' => 'required|date_format:H:i',
            'usuario_id' => 'required|exists:usuarios,id',
            'usuario_anterior_id' => 'nullable|exists:usuarios,id',
            'area_externa_a' => 'nullable|string',
            'area_interna_a' => 'nullable|string',
            'area_externa_b' => 'nullable|string',
            'area_interna_b' => 'nullable|string',
            'area_externa_c' => 'nullable|string',
            'area_interna_c' => 'nullable|string',
            'outras_observacoes' => 'nullable|string',
        ], ['usuario_id.required' => 'Informe quem fez a vistoria.']);
    }
}
