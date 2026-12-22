@php use App\Support\Formata; @endphp
<x-layout title="Reservas">
    <x-page-head title="Reservas" sub="Locações de salas e espaços">
        <x-slot:actions>
            <a class="btn btn-primary" href="{{ route('reservas.create') }}"><x-icon name="plus" /> Nova reserva</a>
        </x-slot:actions>
    </x-page-head>

    <div class="card">
        <form class="toolbar" method="GET" data-autosubmit>
            <div class="tabs">
                @foreach (['futuras' => 'Próximas', 'passadas' => 'Encerradas', 'todas' => 'Todas'] as $k => $v)
                    <a href="{{ request()->fullUrlWithQuery(['quando' => $k, 'page' => null]) }}" @class(['active' => $quando === $k])>{{ $v }}</a>
                @endforeach
            </div>
            <input type="hidden" name="quando" value="{{ $quando }}">
            <div class="search"><x-icon name="search" /><input class="input" name="q" value="{{ request('q') }}" placeholder="Temática, contato, empresa…"></div>
            <select name="sala" class="select">
                <option value="">Todas as salas</option>
                @foreach ($salas as $id => $nome)<option value="{{ $id }}" @selected(request('sala') == $id)>{{ $nome }}</option>@endforeach
            </select>
            <select name="pagamento" class="select">
                <option value="">Qualquer pagamento</option>
                @foreach (config('infoinova.pagamento_status') as $k => $v)<option value="{{ $k }}" @selected(request('pagamento') === $k)>{{ $v }}</option>@endforeach
            </select>
        </form>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Reserva</th><th>Sala</th><th>Datas</th><th>Responsável</th><th class="right">Total</th><th>Pagamento</th></tr></thead>
                <tbody>
                @forelse ($reservas as $r)
                    <tr class="row-link" data-href="{{ route('reservas.show', $r) }}">
                        <td style="max-width:360px">
                            <a href="{{ route('reservas.show', $r) }}" class="primary">{{ $r->titulo }}</a>
                            <div class="sub mono">#{{ $r->id }}</div>
                        </td>
                        <td>{{ $r->sala?->nome }}@if ($r->sala && ! $r->sala->disponivel)<div><span class="badge bad" title="{{ $r->sala->aviso_indisponivel }}">Sala desabilitada</span></div>@endif</td>
                        <td class="nowrap">
                            <span class="mono">{{ Formata::data($r->datas_min_data, 'd/m/y') }}</span>
                            @if ($r->datas_count > 1)
                                <div class="sub">{{ $r->datas_count }} datas · até {{ Formata::data($r->datas_max_data, 'd/m') }}</div>
                            @endif
                        </td>
                        <td style="max-width:240px">{{ $r->responsavel }}</td>
                        <td class="right mono nowrap">{{ Formata::moeda($r->valor_total) }}</td>
                        <td><x-status :valor="$r->st_pagamento" /></td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty icon="clipboard">Nenhuma reserva encontrada.</x-empty></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $reservas->links() }}
    </div>
</x-layout>
