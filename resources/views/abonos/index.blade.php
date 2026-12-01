<x-layout title="Abonos">
    <x-page-head title="Abonos" :sub="'Abonos lançados em '.$ano">
        <x-slot:actions>
            <form method="GET" data-autosubmit class="day-nav">
                <select name="ano" class="select" style="width:110px;height:34px">
                    @foreach ($anos as $a)<option value="{{ $a }}" @selected($a == $ano)>{{ $a }}</option>@endforeach
                </select>
                <label class="check small"><input type="checkbox" name="todos" value="1" @checked($todos)> Mostrar toda a equipe</label>
            </form>
            <a class="btn btn-primary" href="{{ route('afastamentos.create') }}"><x-icon name="plus" /> Lançar abono</a>
        </x-slot:actions>
    </x-page-head>
    <div class="stats">
        <div class="stat"><div class="stat-label">Abonos no ano</div><div class="stat-value">{{ $abonos->flatten()->count() }}</div></div>
        <div class="stat"><div class="stat-label">Pessoas com abono</div><div class="stat-value">{{ $abonos->count() }}</div></div>
        <div class="stat"><div class="stat-label">Média por pessoa</div><div class="stat-value">{{ $abonos->count() ? number_format($abonos->flatten()->count() / $abonos->count(), 1, ',', '') : '0' }}</div></div>
    </div>
    <div class="card">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Colaborador</th><th class="right" style="width:80px">Total</th><th>Datas</th></tr></thead>
                <tbody>
                @forelse ($colaboradores as $l)
                    <tr>
                        <td><div class="person"><x-avatar :usuario="$l->usuario" size="sm" /><a class="primary" href="{{ route('afastamentos.index', ['usuario' => $l->usuario->id, 'visao' => 'registros']) }}">{{ $l->usuario->nome_exibicao }}</a></div></td>
                        <td class="right mono" style="font-size:15px">{{ $l->abonos->count() }}</td>
                        <td><div class="chips">@foreach ($l->abonos as $ab)<a class="chip mono" href="{{ route('afastamentos.show', $ab) }}">{{ $ab->data_inicio->format('d/m') }}</a>@endforeach</div></td>
                    </tr>
                @empty
                    <tr><td colspan="3"><x-empty icon="badge-check">Nenhum abono lançado em {{ $ano }}.</x-empty></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layout>
