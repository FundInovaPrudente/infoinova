<?php

namespace App\Http\Controllers;

use App\Models\Afastamento;
use App\Models\TipoAfastamento;
use App\Models\Usuario;
use App\Support\Arquivo;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AfastamentoController extends Controller
{
    public function index(Request $request)
    {
        $visao = $request->query('visao', $request->hasAny(['q', 'tipo', 'usuario', 'de']) ? 'registros' : 'hoje');
        $tipos = TipoAfastamento::orderBy('categoria')->pluck('categoria', 'id');

        if ($visao === 'hoje') {
            $hoje = today();
            $atuais = Afastamento::with(['usuario', 'tipo'])->noDia($hoje)->get()->sortBy('usuario.nome');
            $proximos = Afastamento::with(['usuario', 'tipo'])
                ->whereBetween('data_inicio', [$hoje->copy()->addDay()->toDateString(), $hoje->copy()->addDays(14)->toDateString()])
                ->orderBy('data_inicio')->get();

            return view('afastamentos.hoje', compact('visao', 'atuais', 'proximos', 'tipos'));
        }

        $afastamentos = Afastamento::with(['usuario', 'tipo'])
            ->when($request->filled('q'), fn ($q) => $q->whereHas('usuario', fn ($u) => $u->where('nome', 'like', '%'.$request->q.'%')))
            ->when($request->filled('usuario'), fn ($q) => $q->where('usuario_id', $request->integer('usuario')))
            ->when($request->filled('tipo'), fn ($q) => $q->where('tipo_afastamento_id', $request->integer('tipo')))
            ->when($request->filled('de'), fn ($q) => $q->where(fn ($q) => $q->where('data_termino', '>=', $request->de)->orWhere('data_inicio', '>=', $request->de)))
            ->when($request->filled('ate'), fn ($q) => $q->where('data_inicio', '<=', $request->ate))
            ->orderByDesc('data_inicio')->orderByDesc('id')
            ->paginate(30)->withQueryString();

        $pessoa = $request->filled('usuario') ? Usuario::find($request->integer('usuario')) : null;

        return view('afastamentos.index', compact('visao', 'afastamentos', 'tipos', 'pessoa'));
    }

    public function create(Request $request)
    {
        $a = new Afastamento(['data_inicio' => today(), 'usuario_id' => $request->integer('usuario') ?: null]);
        $a->setRelation('usuario', $a->usuario_id ? Usuario::find($a->usuario_id) : null);

        return view('afastamentos.form', ['afastamento' => $a, 'tipos' => TipoAfastamento::orderBy('categoria')->pluck('categoria', 'id')]);
    }

    public function store(Request $request)
    {
        $a = Afastamento::create($this->validar($request));

        return redirect()->route('afastamentos.show', $a)->with('ok', 'Afastamento registrado.');
    }

    public function show(Afastamento $afastamento)
    {
        $afastamento->load(['usuario', 'tipo']);
        $noAno = Afastamento::with('tipo')->where('usuario_id', $afastamento->usuario_id)
            ->whereYear('data_inicio', $afastamento->data_inicio->year)
            ->orderByDesc('data_inicio')->get();

        return view('afastamentos.show', compact('afastamento', 'noAno'));
    }

    public function edit(Afastamento $afastamento)
    {
        return view('afastamentos.form', ['afastamento' => $afastamento->load('usuario'), 'tipos' => TipoAfastamento::orderBy('categoria')->pluck('categoria', 'id')]);
    }

    public function update(Request $request, Afastamento $afastamento)
    {
        $afastamento->update($this->validar($request));

        return redirect()->route('afastamentos.show', $afastamento)->with('ok', 'Afastamento atualizado.');
    }

    public function destroy(Afastamento $afastamento)
    {
        $afastamento->delete();

        return redirect()->route('afastamentos.index', ['visao' => 'registros'])->with('ok', 'Afastamento excluído.');
    }

    private function validar(Request $request): array
    {
        $v = $request->validate([
            'usuario_id' => 'required|exists:usuarios,id',
            'tipo_afastamento_id' => 'required|exists:tipo_afastamentos,id',
            'data_inicio' => 'required|date',
            'data_termino' => 'nullable|date|after_or_equal:data_inicio',
            'dias' => 'nullable|integer|min:0',
            'horas' => 'nullable|date_format:H:i',
            'arquivo' => 'nullable|file|max:10240|mimes:pdf,jpg,jpeg,png',
        ], ['usuario_id.required' => 'Escolha o colaborador.']);

        $v['data_termino'] ??= $v['data_inicio'];
        if (blank($v['dias'] ?? null) && blank($v['horas'] ?? null)) {
            $v['dias'] = Carbon::parse($v['data_inicio'])->diffInDays(Carbon::parse($v['data_termino'])) + 1;
        }
        if ($request->hasFile('arquivo')) {
            $tipo = TipoAfastamento::find($v['tipo_afastamento_id'])->categoria;
            $v['arquivo'] = Arquivo::salvar($request->file('arquivo'), 'afastamentos', $tipo.'_'.$v['usuario_id']);
        } else {
            unset($v['arquivo']);
        }

        return $v;
    }
}
