@php
    use App\Support\Formata;
    use App\Models\ReservaOnline;
    $abas = ['em_analise' => 'Para conferir', 'pre_reserva' => 'Aguardando pagamento', 'confirmada' => 'Confirmadas', 'cancelada' => 'Canceladas', 'expirada' => 'Expiradas', 'todas' => 'Todas'];
@endphp
<x-layout title="Reservas online">
    <x-page-head title="Reservas online" sub="Pré-reservas feitas pelo site. Confira o Pix e confirme: a reserva entra na agenda na hora.">
        <x-slot:actions>
            <a class="btn" href="{{ route('reservas-online.espacos') }}"><x-icon name="settings" /> Espaços, fotos e preços</a>
            <a class="btn" href="{{ route('reservar.catalogo') }}" target="_blank"><x-icon name="door" /> Ver como o cliente vê</a>
        </x-slot:actions>
    </x-page-head>

    <div class="stats">
        <a class="stat" href="?status=em_analise"><span class="stat-ic c-blue"><x-icon name="inbox" /></span><div><div class="stat-label">Para conferir</div><div class="stat-value">{{ $contagem['em_analise'] ?? 0 }}</div></div></a>
        <a class="stat" href="?status=pre_reserva"><span class="stat-ic c-orange"><x-icon name="clock" /></span><div><div class="stat-label">Aguardando pagamento</div><div class="stat-value">{{ $contagem['pre_reserva'] ?? 0 }}</div></div></a>
        <a class="stat" href="?status=confirmada"><span class="stat-ic c-green"><x-icon name="check" /></span><div><div class="stat-label">Confirmadas</div><div class="stat-value">{{ $contagem['confirmada'] ?? 0 }}</div></div></a>
        <a class="stat" href="?status=cancelada"><span class="stat-ic c-red"><x-icon name="x" /></span><div><div class="stat-label">Canceladas / expiradas</div><div class="stat-value">{{ ($contagem['cancelada'] ?? 0) + ($contagem['expirada'] ?? 0) }}</div></div></a>
    </div>

    <div class="card">
        <form class="toolbar" method="GET">
            <div class="tabs">
                @foreach ($abas as $k => $v)
                    <a href="{{ request()->fullUrlWithQuery(['status' => $k, 'page' => null]) }}" @class(['active' => $status === $k])>{{ $v }}</a>
                @endforeach
            </div>
            <input type="hidden" name="status" value="{{ $status }}">
            <div class="search"><x-icon name="search" /><input class="input" name="q" value="{{ request('q') }}" placeholder="Código, evento ou cliente…"></div>
        </form>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Reserva</th><th>Cliente</th><th>Espaços</th><th>Datas</th><th class="right">Valor</th><th>Situação</th></tr></thead>
                <tbody>
                @forelse ($reservas as $r)
                    <tr class="row-link" data-href="{{ route('reservas-online.show', $r) }}">
                        <td style="max-width:280px"><a class="primary" href="{{ route('reservas-online.show', $r) }}">{{ $r->tematica }}</a><div class="sub mono">{{ $r->codigo }} · {{ $r->created_at->format('d/m H:i') }}</div></td>
                        <td>
                            <div class="person"><x-avatar :usuario="$r->usuario" size="sm" /><div class="person-text"><span class="primary">{{ $r->usuario?->nome_exibicao }}</span>@if($r->empresa)<div class="sub">{{ $r->empresa->nome }}</div>@endif</div></div>
                        </td>
                        <td>{{ $r->espacos_nomes }}@if($r->itens->count() > 1)<div class="sub">{{ $r->itens->count() }} espaços</div>@endif</td>
                        <td class="mono nowrap">{{ $r->datas->first()?->data->format('d/m/Y') }}@if($r->datas->count() > 1)<div class="sub">+{{ $r->datas->count() - 1 }}</div>@endif</td>
                        <td class="right mono nowrap">{{ Formata::moeda((float) $r->valor_total) }}</td>
                        <td>
                            <span class="badge {{ $r->status_cor }}">{{ $r->status_label }}</span>
                            @if ($r->status === 'pre_reserva')<div class="sub">vence {{ $r->expira_em->format('d/m H:i') }}</div>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty icon="inbox">Nenhuma reserva aqui.</x-empty></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $reservas->links() }}
    </div>
</x-layout>
