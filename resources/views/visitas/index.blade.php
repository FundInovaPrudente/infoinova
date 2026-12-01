@php use App\Support\Formata; @endphp
<x-layout title="Visitas técnicas">
    <x-page-head title="Visitas técnicas" sub="Escolas e grupos que visitam a Inova">
        <x-slot:actions><a class="btn btn-primary" href="{{ route('visitas.create') }}"><x-icon name="plus" /> Nova visita</a></x-slot:actions>
    </x-page-head>
    <div class="card">
        <form class="toolbar" method="GET">
            <div class="tabs">
                @foreach (['proximas' => 'Próximas', 'realizadas' => 'Realizadas', 'todas' => 'Todas'] as $k => $v)
                    <a href="{{ request()->fullUrlWithQuery(['quando' => $k, 'page' => null]) }}" @class(['active' => $quando === $k])>{{ $v }}</a>
                @endforeach
            </div>
            <input type="hidden" name="quando" value="{{ $quando }}">
            <div class="search"><x-icon name="search" /><input class="input" name="q" value="{{ request('q') }}" placeholder="Buscar visita…"></div>
        </form>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Visita</th><th>Data</th><th>Responsável</th><th class="right">Participantes</th></tr></thead>
                <tbody>
                @forelse ($visitas as $v)
                    <tr class="row-link" data-href="{{ route('visitas.show', $v) }}">
                        <td style="max-width:420px"><a class="primary" href="{{ route('visitas.show', $v) }}">{{ $v->titulo }}</a>@if($v->observacoes)<div class="sub">{{ \Illuminate\Support\Str::limit($v->observacoes, 90) }}</div>@endif</td>
                        <td class="mono nowrap">{{ Formata::data($v->datas_min_data, 'd/m/y') }}@if($v->datas_count > 1)<div class="sub">{{ $v->datas_count }} datas</div>@endif</td>
                        <td>{{ $v->responsavel ?? '—' }}</td>
                        <td class="right mono">{{ $v->qtd_participantes ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4"><x-empty icon="map">Nenhuma visita encontrada.</x-empty></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $visitas->links() }}
    </div>
</x-layout>
