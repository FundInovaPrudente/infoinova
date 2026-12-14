@php use App\Support\Formata; $podeEmpresas = auth()->user()->pode('empresas'); @endphp
<x-layout title="Impressões">
    <x-page-head title="Impressões" sub="Controle da cota de impressão das empresas, registrado pela recepção">
        <x-slot:actions>
            <div class="tabs">
                <a href="{{ route('impressoes.index') }}" @class(['active' => $visao === 'hoje'])>Hoje</a>
                <a href="{{ route('impressoes.index', ['visao' => 'mes']) }}" @class(['active' => $visao === 'mes'])>Resumo do mês</a>
                <a href="{{ route('impressoes.index', ['visao' => 'historico']) }}" @class(['active' => $visao === 'historico'])>Histórico</a>
            </div>
        </x-slot:actions>
    </x-page-head>

    @if ($visao === 'hoje')
        <div class="stack">
            @include('impressoes._form')
            <div class="split">
                <section class="card">
                    <div class="card-head">
                        <h2>{{ $dia->isToday() ? 'Impressões de hoje' : 'Impressões de '.$dia->format('d/m/Y') }}</h2>
                        <form class="day-nav" method="GET" style="width:auto">
                            <a class="btn btn-sm btn-icon" href="?data={{ $dia->copy()->subDay()->toDateString() }}" aria-label="Dia anterior"><x-icon name="chevron-left" /></a>
                            <input type="date" name="data" value="{{ $dia->toDateString() }}" max="{{ today()->toDateString() }}" class="input" style="height:30px;width:140px" onchange="this.form.submit()">
                            @unless ($dia->isToday())<a class="btn btn-sm btn-icon" href="?data={{ $dia->copy()->addDay()->toDateString() }}" aria-label="Próximo dia"><x-icon name="chevron-right" /></a>@endunless
                        </form>
                    </div>
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>Empresa</th><th class="right">Folhas</th><th>Quem pediu</th><th>Registrado</th><th></th></tr></thead>
                            <tbody>
                            @forelse ($registros as $r)
                                <tr>
                                    <td><span class="primary">{{ $r->empresa?->nome }}</span>@if($r->observacao)<div class="sub">{{ $r->observacao }}</div>@endif</td>
                                    <td class="right mono" style="font-weight:600">{{ $r->folhas }}</td>
                                    <td>{{ $r->quem ?? '—' }}</td>
                                    <td><span class="mono small">{{ $r->created_at->format('H:i') }}</span> <span class="sub">{{ \Illuminate\Support\Str::before($r->registrado_por, ' ') }}</span></td>
                                    <td class="right nowrap">
                                        @if ($r->excedente)<span class="badge bad">Excedente</span>@endif
                                        <form method="POST" action="{{ route('impressoes.destroy', $r) }}" style="display:inline" data-confirm="Apagar este registro de {{ $r->folhas }} folha(s)?">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm btn-icon" title="Apagar (lançado errado)"><x-icon name="trash" /></button></form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5"><x-empty icon="printer">Nenhuma impressão registrada neste dia.</x-empty></td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
                <section class="card">
                    <div class="card-head"><h2>Cota das empresas</h2><span class="hint">no dia · no mês</span></div>
                    @forelse ($porEmpresa as $l)
                        @if ($loop->first)<ul class="people">@endif
                        <li style="display:block">
                            <div style="font-weight:500;margin-bottom:6px">{{ $l->empresa?->nome }}</div>
                            <div class="print-live-bars">
                                <x-cota :usado="$l->dia" :limite="$limites['dia']" rotulo="Dia" />
                                <x-cota :usado="$l->mes" :limite="$limites['mes']" rotulo="Mês" />
                            </div>
                        </li>
                        @if ($loop->last)</ul>@endif
                    @empty
                        <x-empty icon="building">As empresas que imprimirem aparecem aqui.</x-empty>
                    @endforelse
                </section>
            </div>
        </div>
    @elseif ($visao === 'mes')
        <div class="card">
            <form class="toolbar" method="GET" data-autosubmit>
                <input type="hidden" name="visao" value="mes">
                <input type="month" name="mes" value="{{ $mes->format('Y-m') }}" max="{{ today()->format('Y-m') }}" class="input" style="width:170px">
                <div class="search"><x-icon name="search" /><input class="input" name="q" value="{{ request('q') }}" placeholder="Buscar empresa…"></div>
                <div class="spacer"></div>
                <a class="btn btn-sm" href="{{ request()->fullUrlWithQuery(['formato' => 'csv']) }}"><x-icon name="download" /> Exportar CSV</a>
                <a class="btn btn-sm btn-primary" href="{{ route('impressoes.index') }}#registrar"><x-icon name="plus" /> Registrar</a>
            </form>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Empresa</th><th style="width:260px">Uso no mês</th><th class="right">Maior uso num dia</th><th class="right">Registros</th><th>Última</th></tr></thead>
                    <tbody>
                    @forelse ($empresas as $l)
                        <tr @if($l->total) class="row-link" data-href="{{ route('impressoes.index', ['visao' => 'historico', 'empresa' => $l->empresa->id, 'de' => $mes->copy()->startOfMonth()->toDateString(), 'ate' => $mes->copy()->endOfMonth()->toDateString()]) }}" @endif>
                            <td><span class="primary">{{ $l->empresa->nome }}</span>@if($l->excedentes)<div class="sub" style="color:var(--bad)">{{ $l->excedentes }} {{ $l->excedentes == 1 ? 'impressão excedente' : 'impressões excedentes' }}</div>@endif</td>
                            <td><x-cota :usado="$l->total" :limite="$limites['mes']" /></td>
                            <td class="right mono" @if($l->pico > $limites['dia']) style="color:var(--bad);font-weight:600" @endif>{{ $l->pico ?: '—' }}</td>
                            <td class="right mono">{{ $l->vezes ?: '—' }}</td>
                            <td class="mono small">{{ $l->ultima ? Formata::data($l->ultima, 'd/m') : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><x-empty icon="printer">Nenhuma empresa encontrada.</x-empty></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-foot small muted">Aparecem as empresas com modalidade ativa (residentes) e qualquer outra que tenha impresso no mês.</div>
        </div>
    @else
        <div class="card">
            <form class="toolbar" method="GET" data-autosubmit>
                <input type="hidden" name="visao" value="historico">
                <div class="ac" data-ac="{{ route('busca', 'empresas') }}" style="flex:1 1 240px;max-width:320px">
                    <input type="hidden" name="empresa" value="{{ $empresa?->id }}" onchange="this.form.requestSubmit()">
                    <input type="text" class="input" value="{{ $empresa?->nome }}" placeholder="Filtrar por empresa…" autocomplete="off" style="width:100%">
                </div>
                @if ($empresa)<a class="chip" href="{{ request()->fullUrlWithQuery(['empresa' => null]) }}">Limpar empresa ✕</a>@endif
                <label class="small muted">De</label><input type="date" name="de" value="{{ $de?->toDateString() }}" class="input">
                <label class="small muted">até</label><input type="date" name="ate" value="{{ $ate?->toDateString() }}" class="input">
                <label class="check small"><input type="checkbox" name="excedentes" value="1" @checked(request()->boolean('excedentes'))> Só excedentes</label>
                <div class="spacer"></div>
                <a class="btn btn-sm" href="{{ request()->fullUrlWithQuery(['formato' => 'csv']) }}"><x-icon name="download" /> Exportar CSV</a>
            </form>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Data</th><th>Empresa</th><th class="right">Folhas</th><th>Quem pediu</th><th>Registrado por</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($registros as $r)
                        <tr>
                            <td class="mono nowrap">{{ $r->data->format('d/m/Y') }}</td>
                            <td><span class="primary">{{ $r->empresa?->nome }}</span>@if($r->observacao)<div class="sub">{{ $r->observacao }}</div>@endif</td>
                            <td class="right mono" style="font-weight:600">{{ $r->folhas }}</td>
                            <td>{{ $r->quem ?? '—' }}</td>
                            <td class="small">{{ $r->registrado_por }}</td>
                            <td class="right">@if ($r->excedente)<span class="badge bad">Excedente</span>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-empty icon="printer">Nenhum registro encontrado.</x-empty></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $registros->links() }}
        </div>
    @endif
</x-layout>
