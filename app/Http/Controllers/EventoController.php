<?php

namespace App\Http\Controllers;

use App\Models\Evento;
use App\Models\TipoEvento;
use App\Support\Arquivo;
use Illuminate\Http\Request;

class EventoController extends Controller
{
    public function index(Request $request)
    {
        $quando = $request->query('quando', 'proximos');
        $agora = now();

        $eventos = Evento::with(['tipo', 'empresa', 'setor', 'usuario'])
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($q) => $q->where('titulo', 'like', '%'.$request->q.'%')->orWhere('ministrante', 'like', '%'.$request->q.'%')))
            ->when($request->filled('tipo'), fn ($q) => $q->where('tipo_evento_id', $request->integer('tipo')))
            ->when($quando === 'proximos', fn ($q) => $q->where('data_horario_termino', '>=', $agora)->orderBy('data_horario_inicio'))
            ->when($quando === 'realizados', fn ($q) => $q->where('data_horario_termino', '<', $agora)->orderByDesc('data_horario_inicio'))
            ->when($quando === 'todos', fn ($q) => $q->orderByDesc('data_horario_inicio'))
            ->paginate(25)->withQueryString();

        return view('eventos.index', [
            'eventos' => $eventos,
            'quando' => $quando,
            'tipos' => TipoEvento::orderBy('categoria')->pluck('categoria', 'id'),
        ]);
    }

    public function create()
    {
        return view('eventos.form', ['evento' => new Evento(['st_ativo' => true]), 'tipos' => TipoEvento::orderBy('categoria')->pluck('categoria', 'id')]);
    }

    public function store(Request $request)
    {
        $evento = Evento::create($this->validar($request));

        return redirect()->route('eventos.show', $evento)->with('ok', 'Evento cadastrado.');
    }

    public function show(Evento $evento)
    {
        $evento->load(['tipo', 'empresa', 'setor', 'usuario', 'reservas.sala', 'reservas.datas']);

        return view('eventos.show', compact('evento'));
    }

    public function edit(Evento $evento)
    {
        return view('eventos.form', ['evento' => $evento, 'tipos' => TipoEvento::orderBy('categoria')->pluck('categoria', 'id')]);
    }

    public function update(Request $request, Evento $evento)
    {
        $evento->update($this->validar($request));

        return redirect()->route('eventos.show', $evento)->with('ok', 'Evento atualizado.');
    }

    public function destroy(Evento $evento)
    {
        if ($evento->reservas()->exists()) {
            return back()->with('erro', 'Este evento tem reservas vinculadas. Desvincule ou exclua as reservas antes.');
        }
        $evento->delete();

        return redirect()->route('eventos.index')->with('ok', 'Evento excluído.');
    }

    private function validar(Request $request): array
    {
        $v = $request->validate([
            'titulo' => 'required|string|max:255',
            'tipo_evento_id' => 'nullable|exists:tipo_eventos,id',
            'data_horario_inicio' => 'required|date',
            'data_horario_termino' => 'required|date|after_or_equal:data_horario_inicio',
            'ministrante' => 'nullable|string|max:255',
            'usuario_id' => 'nullable|exists:usuarios,id',
            'empresa_id' => 'nullable|exists:empresas,id',
            'setor_id' => 'nullable|exists:setores,id',
            'qtd_inscritos' => 'nullable|integer|min:0',
            'qtd_participantes' => 'nullable|integer|min:0',
            'resumo' => 'nullable|string',
            'observacoes' => 'nullable|string',
            'imagem' => 'nullable|image|max:5120',
        ]);
        $v['st_ativo'] = $request->boolean('st_ativo');
        if ($request->hasFile('imagem')) {
            $v['imagem'] = Arquivo::salvar($request->file('imagem'), 'eventos', $v['titulo']);
        } else {
            unset($v['imagem']);
        }

        return $v;
    }
}
