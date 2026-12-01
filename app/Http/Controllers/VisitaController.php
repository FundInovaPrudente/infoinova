<?php

namespace App\Http\Controllers;

use App\Models\DataAgenda;
use App\Models\Sala;
use App\Models\Visita;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VisitaController extends Controller
{
    public function index(Request $request)
    {
        $quando = $request->query('quando', 'proximas');
        $hoje = today()->toDateString();

        $visitas = Visita::with(['empresa', 'setor', 'usuario'])
            ->withMin('datas', 'data')->withCount('datas')
            ->when($request->filled('q'), fn ($q) => $q->where('titulo', 'like', '%'.$request->q.'%'))
            ->when($quando === 'proximas', fn ($q) => $q->whereHas('datas', fn ($d) => $d->where('data', '>=', $hoje))->orderBy('datas_min_data'))
            ->when($quando === 'realizadas', fn ($q) => $q->whereDoesntHave('datas', fn ($d) => $d->where('data', '>=', $hoje))->orderByDesc('datas_min_data'))
            ->when($quando === 'todas', fn ($q) => $q->orderByDesc('datas_min_data'))
            ->paginate(25)->withQueryString();

        return view('visitas.index', compact('visitas', 'quando'));
    }

    public function create()
    {
        $visita = new Visita(['empresa_id' => config('infoinova.empresa_casa_id')]);
        $visita->setRelation('empresa', \App\Models\Empresa::find($visita->empresa_id));

        return view('visitas.form', [
            'visita' => $visita,
            'datas' => collect([new DataAgenda(['data' => today()->toDateString(), 'horario_inicio' => '09:00', 'horario_termino' => '11:00'])]),
            'salas' => Sala::orderBy('nome')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $visita = DB::transaction(function () use ($request) {
            [$dados, $datas] = $this->validar($request);
            $visita = Visita::create($dados);
            $this->salvarDatas($visita, $datas);

            return $visita;
        });

        return redirect()->route('visitas.show', $visita)->with('ok', 'Visita cadastrada.');
    }

    public function show(Visita $visita)
    {
        $visita->load(['datas.sala', 'empresa', 'setor', 'usuario']);

        return view('visitas.show', compact('visita'));
    }

    public function edit(Visita $visita)
    {
        $visita->load(['datas', 'empresa', 'setor', 'usuario']);

        return view('visitas.form', ['visita' => $visita, 'datas' => $visita->datas, 'salas' => Sala::orderBy('nome')->get()]);
    }

    public function update(Request $request, Visita $visita)
    {
        DB::transaction(function () use ($request, $visita) {
            [$dados, $datas] = $this->validar($request);
            $visita->update($dados);
            $this->salvarDatas($visita, $datas);
        });

        return redirect()->route('visitas.show', $visita)->with('ok', 'Visita atualizada.');
    }

    public function destroy(Visita $visita)
    {
        $visita->delete();

        return redirect()->route('visitas.index')->with('ok', 'Visita excluída.');
    }

    private function validar(Request $request): array
    {
        $v = $request->validate([
            'titulo' => 'required|string|max:255',
            'observacoes' => 'nullable|string',
            'qtd_participantes' => 'nullable|integer|min:0',
            'usuario_id' => 'nullable|exists:usuarios,id',
            'empresa_id' => 'nullable|exists:empresas,id',
            'setor_id' => 'nullable|exists:setores,id',
            'datas' => 'required|array|min:1',
            'datas.*.id' => 'nullable|integer',
            'datas.*.data' => 'required|date',
            'datas.*.sala_id' => 'nullable|exists:salas,id',
            'datas.*.horario_inicio' => 'required|date_format:H:i',
            'datas.*.horario_termino' => 'required|date_format:H:i',
            'datas.*.cancelada' => 'nullable',
        ]);
        $datas = collect($v['datas'])->map(fn ($d) => [
            'id' => $d['id'] ?? null,
            'data' => $d['data'],
            'sala_id' => $d['sala_id'] ?? null,
            'horario_inicio' => $d['horario_inicio'],
            'horario_termino' => $d['horario_termino'],
            'st_cancelamento' => ! empty($d['cancelada']) ? 'SIM' : null,
        ])->values();
        unset($v['datas']);

        return [$v, $datas];
    }

    private function salvarDatas(Visita $visita, $datas): void
    {
        $manter = [];
        foreach ($datas as $d) {
            $campos = collect($d)->except('id')->all();
            $existente = $d['id'] ? DataAgenda::where('visita_id', $visita->id)->whereKey($d['id'])->first() : null;
            if ($existente) {
                $existente->update($campos);
                $manter[] = $existente->id;
            } else {
                $manter[] = DataAgenda::create($campos + ['visita_id' => $visita->id])->id;
            }
        }
        DataAgenda::where('visita_id', $visita->id)->whereNotIn('id', $manter)->delete();
    }
}
