<x-layout title="Relatório de afastamentos">
    <x-page-head title="Afastamentos" :sub="$de->format('d/m/Y').' a '.$ate->format('d/m/Y')" :crumbs="['Relatórios' => route('relatorios.index')]" />
    <div class="stats">
        <div class="stat"><div class="stat-label">Registros</div><div class="stat-value">{{ $registros->count() }}</div></div>
        <div class="stat"><div class="stat-label">Dias no período</div><div class="stat-value">{{ $registros->sum('dias_periodo') }}</div></div>
        <div class="stat"><div class="stat-label">Pessoas</div><div class="stat-value">{{ $porPessoa->count() }}</div></div>
    </div>
    <div class="card" style="margin-bottom:18px">
        <x-periodo :de="$de" :ate="$ate">
            <select name="tipo" class="select"><option value="">Todos os tipos</option>@foreach ($tipos as $id => $t)<option value="{{ $id }}" @selected(request('tipo') == $id)>{{ $t }}</option>@endforeach</select>
        </x-periodo>
        <div class="grid-2" style="gap:0">
            <div style="border-right:1px solid var(--line)">
                <div class="card-head"><h3>Por tipo</h3></div>
                <table class="table"><thead><tr><th>Tipo</th><th class="right">Registros</th><th class="right">Dias</th></tr></thead><tbody>
                @forelse ($porTipo as $l)
                    <tr><td>{{ $l->tipo }}</td><td class="right mono">{{ $l->qtd }}</td><td class="right mono">{{ $l->dias }}</td></tr>
                @empty
                    <tr><td colspan="3" class="muted">Nada no período.</td></tr>
                @endforelse
                </tbody></table>
            </div>
            <div>
                <div class="card-head"><h3>Por colaborador</h3></div>
                <table class="table"><thead><tr><th>Colaborador</th><th class="right">Registros</th><th class="right">Dias</th></tr></thead><tbody>
                @forelse ($porPessoa as $l)
                    <tr class="row-link" data-href="{{ route('afastamentos.index', ['usuario' => $l->usuario?->id, 'visao' => 'registros']) }}"><td>{{ $l->usuario?->nome_exibicao }}</td><td class="right mono">{{ $l->qtd }}</td><td class="right mono">{{ $l->dias }}</td></tr>
                @empty
                    <tr><td colspan="3" class="muted">Nada no período.</td></tr>
                @endforelse
                </tbody></table>
            </div>
        </div>
    </div>
</x-layout>
