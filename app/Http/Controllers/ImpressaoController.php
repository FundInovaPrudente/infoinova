<?php

namespace App\Http\Controllers;

use App\Models\Empresa;
use App\Models\Impressao;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Controle de impressão: cota de folhas por empresa (por dia e por mês). */
class ImpressaoController extends Controller
{
    public function index(Request $request)
    {
        $visao = in_array($request->query('visao'), ['hoje', 'mes', 'historico']) ? $request->query('visao') : 'hoje';
        $limites = Impressao::limites();
        $dados = compact('visao', 'limites');

        if ($visao === 'hoje') {
            $dia = $this->data($request->query('data')) ?? today();
            $registros = Impressao::with(['empresa', 'usuario'])->whereDate('data', $dia->toDateString())->latest()->get();
            $mesPorEmpresa = Impressao::whereIn('empresa_id', $registros->pluck('empresa_id')->unique())
                ->whereBetween('data', [$dia->copy()->startOfMonth()->toDateString(), $dia->copy()->endOfMonth()->toDateString()])
                ->selectRaw('empresa_id, sum(folhas) as total')->groupBy('empresa_id')->pluck('total', 'empresa_id');
            $porEmpresa = $registros->groupBy('empresa_id')->map(fn ($g) => (object) [
                'empresa' => $g->first()->empresa,
                'dia' => $g->sum('folhas'),
                'mes' => (int) ($mesPorEmpresa[$g->first()->empresa_id] ?? 0),
            ])->sortByDesc('dia')->values();

            return view('impressoes.index', $dados + compact('dia', 'registros', 'porEmpresa'));
        }

        if ($visao === 'mes') {
            $mes = $this->mes($request->query('mes'));
            [$ini, $fim] = [$mes->copy()->startOfMonth()->toDateString(), $mes->copy()->endOfMonth()->toDateString()];
            $uso = Impressao::whereBetween('data', [$ini, $fim])
                ->selectRaw('empresa_id, sum(folhas) as total, count(*) as vezes, sum(case when excedente then 1 else 0 end) as excedentes, max(data) as ultima')
                ->groupBy('empresa_id')->get()->keyBy('empresa_id');
            // maior uso num mesmo dia, para ver quem passou do limite diário
            $picos = Impressao::whereBetween('data', [$ini, $fim])
                ->selectRaw('empresa_id, data, sum(folhas) as total')->groupBy('empresa_id', 'data')->get()
                ->groupBy('empresa_id')->map(fn ($g) => (int) $g->max('total'));

            $empresas = Empresa::query()
                ->where(fn ($q) => $q->whereIn('id', $uso->keys())
                    ->orWhere(fn ($q) => $q->where('st_ativo', 1)->whereHas('contratos', fn ($c) => $c->whereNull('data_termino')->orWhere('data_termino', '>=', $ini))))
                ->when($request->filled('q'), fn ($q) => $q->where(fn ($q) => $q->where('nome_fantasia', 'like', '%'.$request->q.'%')->orWhere('razao_social', 'like', '%'.$request->q.'%')))
                ->get()
                ->map(fn ($e) => (object) [
                    'empresa' => $e,
                    'total' => (int) ($uso[$e->id]->total ?? 0),
                    'vezes' => (int) ($uso[$e->id]->vezes ?? 0),
                    'excedentes' => (int) ($uso[$e->id]->excedentes ?? 0),
                    'pico' => $picos[$e->id] ?? 0,
                    'ultima' => $uso[$e->id]->ultima ?? null,
                ])
                ->sortBy([['total', 'desc'], [fn ($a, $b) => strcmp($a->empresa->nome, $b->empresa->nome)]])->values();

            if ($request->query('formato') === 'csv') {
                return $this->csv('impressoes-'.$mes->format('Y-m'), ['Empresa', 'CNPJ', 'Folhas no mês', 'Limite', 'Registros', 'Maior uso em um dia', 'Excedentes'],
                    $empresas->map(fn ($l) => [$l->empresa->nome, $l->empresa->cnpj, $l->total, $limites['mes'], $l->vezes, $l->pico, $l->excedentes]));
            }

            return view('impressoes.index', $dados + compact('mes', 'empresas'));
        }

        // histórico
        $empresa = $request->filled('empresa') ? Empresa::find($request->integer('empresa')) : null;
        $de = $this->data($request->query('de'));
        $ate = $this->data($request->query('ate'));
        $query = Impressao::with(['empresa', 'usuario'])
            ->when($empresa, fn ($q) => $q->where('empresa_id', $empresa->id))
            ->when($de, fn ($q) => $q->where('data', '>=', $de->toDateString()))
            ->when($ate, fn ($q) => $q->where('data', '<=', $ate->toDateString()))
            ->when($request->boolean('excedentes'), fn ($q) => $q->where('excedente', true))
            ->orderByDesc('data')->orderByDesc('id');

        if ($request->query('formato') === 'csv') {
            return $this->csv('impressoes-historico', ['Data', 'Empresa', 'Folhas', 'Quem imprimiu', 'Excedente', 'Observação', 'Registrado por'],
                $query->get()->map(fn ($i) => [$i->data->format('d/m/Y'), $i->empresa?->nome, $i->folhas, $i->quem, $i->excedente ? 'sim' : 'não', $i->observacao, $i->registrado_por]));
        }
        $registros = $query->paginate(40)->withQueryString();

        return view('impressoes.index', $dados + compact('registros', 'empresa', 'de', 'ate'));
    }

    /** Tela da própria empresa: quanto já usou e quanto resta no dia e no mês. */
    public function minhas(Request $request)
    {
        $empresa = $request->user()->empresa;
        $limites = Impressao::limites();
        if (! $empresa) {
            return view('impressoes.minhas', ['empresa' => null, 'limites' => $limites]);
        }
        $uso = Impressao::uso($empresa->id, today());
        $registros = Impressao::with('usuario')->where('empresa_id', $empresa->id)
            ->where('data', '>=', today()->subMonths(2)->startOfMonth()->toDateString())
            ->orderByDesc('data')->orderByDesc('id')->get();
        $meses = $registros->groupBy(fn ($i) => $i->data->format('Y-m'))->map(fn ($g) => $g->sum('folhas'));

        return view('impressoes.minhas', compact('empresa', 'limites', 'uso', 'registros', 'meses'));
    }

    /** Uso da empresa no dia/mês e pessoas vinculadas — usado pelo formulário enquanto a pessoa digita. */
    public function uso(Request $request)
    {
        $empresaId = $request->integer('empresa_id');
        abort_unless($empresaId, 422);
        $data = $this->data($request->query('data')) ?? today();

        return response()->json([
            'uso' => Impressao::uso($empresaId, $data),
            'limites' => Impressao::limites(),
            'pessoas' => Usuario::where('empresa_id', $empresaId)->where('st_ativo', 1)->orderBy('nome')->limit(80)->get()
                ->map(fn ($u) => ['id' => $u->id, 'nome' => $u->nome_exibicao]),
        ]);
    }

    public function store(Request $request)
    {
        $v = $request->validate([
            'empresa_id' => 'required|exists:empresas,id',
            'folhas' => 'required|integer|min:1|max:1000',
            'data' => 'required|date|before_or_equal:today',
            'usuario_id' => 'nullable|exists:usuarios,id',
            'impresso_por' => 'nullable|string|max:255',
            'observacao' => 'nullable|string|max:255',
        ], [
            'empresa_id.required' => 'Escolha a empresa.',
            'folhas.required' => 'Informe quantas folhas.',
            'data.before_or_equal' => 'A data não pode ser no futuro.',
        ]);

        $uso = Impressao::uso($v['empresa_id'], $v['data']);
        $lim = Impressao::limites();
        $novoDia = $uso['dia'] + $v['folhas'];
        $novoMes = $uso['mes'] + $v['folhas'];
        $passou = [];
        if ($novoDia > $lim['dia']) {
            $passou[] = "limite do dia ({$novoDia} de {$lim['dia']} folhas)";
        }
        if ($novoMes > $lim['mes']) {
            $passou[] = "limite do mês ({$novoMes} de {$lim['mes']} folhas)";
        }

        if ($passou && ! $request->boolean('confirmar_excedente')) {
            return back()->withInput()->with('excedente', 'Com essa impressão a empresa passa do '.implode(' e do ', $passou).'.');
        }

        Impressao::create($v + [
            'excedente' => (bool) $passou,
            'registrado_por' => $request->user()->nome,
        ]);

        $empresa = Empresa::find($v['empresa_id']);
        $resta = max(0, $lim['mes'] - $novoMes);

        return redirect()->route('impressoes.index', ['data' => Carbon::parse($v['data'])->toDateString()])
            ->with('ok', "{$v['folhas']} ".($v['folhas'] == 1 ? 'folha registrada' : 'folhas registradas')." para {$empresa->nome}. Restam {$resta} no mês.".($passou ? ' (Registrado como excedente.)' : ''));
    }

    public function destroy(Impressao $impressao)
    {
        $impressao->delete();

        return back()->with('ok', 'Registro de impressão apagado.');
    }

    private function data(?string $valor): ?Carbon
    {
        try {
            return $valor ? Carbon::parse($valor)->startOfDay() : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function mes(?string $valor): Carbon
    {
        try {
            return $valor ? Carbon::createFromFormat('Y-m', $valor)->startOfMonth() : today()->startOfMonth();
        } catch (\Throwable) {
            return today()->startOfMonth();
        }
    }

    private function csv(string $nome, array $cabecalho, $linhas)
    {
        return response()->streamDownload(function () use ($cabecalho, $linhas) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $cabecalho, ';');
            foreach ($linhas as $l) {
                fputcsv($out, $l, ';');
            }
            fclose($out);
        }, $nome.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
