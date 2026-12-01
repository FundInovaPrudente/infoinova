<x-layout title="Vistorias">
    <x-page-head title="Vistorias" sub="Rondas e passagens de turno da vigilância">
        <x-slot:actions>
            <form method="GET" data-autosubmit><input type="month" name="mes" value="{{ request('mes') }}" class="input" style="height:34px"></form>
            <a class="btn btn-primary" href="{{ route('vistorias.create') }}"><x-icon name="plus" /> Nova vistoria</a>
        </x-slot:actions>
    </x-page-head>
    <div class="card">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Data</th><th>Turno</th><th>Vistoriador</th><th>Recebeu de</th><th>Áreas registradas</th></tr></thead>
                <tbody>
                @forelse ($vistorias as $v)
                    <tr class="row-link" data-href="{{ route('vistorias.show', $v) }}">
                        <td class="mono nowrap"><a class="primary" href="{{ route('vistorias.show', $v) }}">{{ $v->data->format('d/m/Y') }}</a> <span class="muted">{{ $v->data->translatedFormat('D') }}</span></td>
                        <td class="mono">{{ substr($v->horario_inicio, 0, 5) }}–{{ substr($v->horario_termino, 0, 5) }}</td>
                        <td>{{ $v->usuario?->nome_exibicao }}</td>
                        <td>{{ $v->anterior?->nome_exibicao ?? '—' }}</td>
                        <td style="width:180px">
                            @php $n = $v->areasPreenchidas(); @endphp
                            <div style="display:flex;gap:8px;align-items:center"><div class="bar" style="flex:1"><span style="width:{{ round($n / 6 * 100) }}%"></span></div><span class="mono small">{{ $n }}/6</span></div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-empty icon="shield">Nenhuma vistoria registrada.</x-empty></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $vistorias->links() }}
    </div>
</x-layout>
