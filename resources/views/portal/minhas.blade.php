@php use App\Support\Formata; @endphp
<x-layout title="Minhas reservas">
    <x-page-head title="Minhas reservas" sub="Acompanhe o pagamento e a confirmação das suas reservas">
        <x-slot:actions><a class="btn btn-primary" href="{{ route('reservar.catalogo') }}"><x-icon name="plus" /> Nova reserva</a></x-slot:actions>
    </x-page-head>
    <div class="card">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Reserva</th><th>Espaços</th><th>Datas</th><th class="right">Valor</th><th>Situação</th></tr></thead>
                <tbody>
                @forelse ($reservas as $r)
                    <tr class="row-link" data-href="{{ route('reservar.show', $r) }}">
                        <td><a class="primary" href="{{ route('reservar.show', $r) }}">{{ $r->tematica }}</a><div class="sub mono">{{ $r->codigo }}</div></td>
                        <td>{{ $r->espacos_nomes }}</td>
                        <td class="mono nowrap">{{ $r->datas->first()?->data->format('d/m/Y') }}@if($r->datas->count() > 1)<div class="sub">+{{ $r->datas->count() - 1 }} {{ $r->datas->count() == 2 ? 'data' : 'datas' }}</div>@endif</td>
                        <td class="right mono nowrap">{{ Formata::moeda((float) $r->valor_total) }}</td>
                        <td>
                            <span class="badge {{ $r->status_cor }}">{{ $r->status_label }}</span>
                            @if ($r->status === 'pre_reserva')<div class="sub">pague até {{ $r->expira_em->format('d/m H:i') }}</div>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-empty icon="door">Você ainda não fez nenhuma reserva. <a class="link" href="{{ route('reservar.catalogo') }}">Ver espaços</a></x-empty></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $reservas->links() }}
    </div>
</x-layout>
