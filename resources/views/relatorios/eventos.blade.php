<x-layout title="Relatório de eventos">
    <x-page-head title="Eventos" :sub="$de->format('d/m/Y').' a '.$ate->format('d/m/Y')" :crumbs="['Relatórios' => route('relatorios.index')]" />
    <div class="stats">
        <div class="stat"><div class="stat-label">Eventos</div><div class="stat-value">{{ $eventos->count() }}</div></div>
        <div class="stat"><div class="stat-label">Inscritos</div><div class="stat-value">{{ $eventos->sum('qtd_inscritos') }}</div></div>
        <div class="stat"><div class="stat-label">Participantes</div><div class="stat-value">{{ $eventos->sum('qtd_participantes') }}</div></div>
    </div>
    <div class="card" style="margin-bottom:18px">
        <x-periodo :de="$de" :ate="$ate">
            <select name="tipo" class="select"><option value="">Todos os tipos</option>@foreach ($tipos as $id => $t)<option value="{{ $id }}" @selected(request('tipo') == $id)>{{ $t }}</option>@endforeach</select>
        </x-periodo>
        <div class="split" style="gap:0;align-items:stretch">
            <div class="table-wrap" style="border-right:1px solid var(--line)">
                <table class="table">
                    <thead><tr><th>Evento</th><th>Data</th><th>Tipo</th><th class="right">Inscritos</th><th class="right">Particip.</th></tr></thead>
                    <tbody>
                    @forelse ($eventos as $e)
                        <tr class="row-link" data-href="{{ route('eventos.show', $e) }}">
                            <td style="max-width:320px"><span class="primary">{{ $e->titulo }}</span><div class="sub">{{ $e->organizador }}</div></td>
                            <td class="mono nowrap">{{ $e->data_horario_inicio->format('d/m/y') }}</td>
                            <td>{{ $e->tipo?->categoria }}</td>
                            <td class="right mono">{{ $e->qtd_inscritos ?? '—' }}</td>
                            <td class="right mono">{{ $e->qtd_participantes ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><x-empty icon="megaphone">Nenhum evento no período.</x-empty></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div>
                <div class="card-head"><h3>Por tipo</h3></div>
                <table class="table"><tbody>
                @foreach ($porTipo as $l)
                    <tr><td>{{ $l->tipo }}</td><td class="right mono">{{ $l->qtd }}</td></tr>
                @endforeach
                </tbody></table>
            </div>
        </div>
    </div>
</x-layout>
