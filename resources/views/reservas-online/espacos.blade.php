<x-layout title="Espaços para reserva online">
    <x-page-head title="Espaços para reserva online" sub="O que aparece para o cliente: fotos, descrição, preço e quais salas da agenda atendem cada espaço." :crumbs="['Reservas online' => route('reservas-online.index')]" />
    <div class="card">
        <table class="table">
            <thead><tr><th></th><th>Espaço</th><th>Preço</th><th>Salas na agenda</th><th>Online</th><th></th></tr></thead>
            <tbody>
            @foreach ($espacos as $e)
                <tr class="row-link" data-href="{{ route('reservas-online.espacos.edit', $e) }}">
                    <td style="width:96px">@if($e->fotos_url)<img src="{{ $e->fotos_url[0] }}" alt="" style="width:80px;height:48px;object-fit:cover;border-radius:6px">@else<span class="small muted">sem foto</span>@endif</td>
                    <td><span class="primary">{{ $e->nome }}</span><div class="sub">{{ $e->capacidade }} · {{ count($e->fotos ?? []) }} {{ count($e->fotos ?? []) == 1 ? 'foto' : 'fotos' }}</div></td>
                    <td class="mono nowrap">{{ $e->preco }}</td>
                    <td class="small">{{ \App\Models\Sala::whereIn('id', $e->salas)->pluck('nome')->join(', ') }}</td>
                    <td>
                        @if (! $e->ativo)<span class="badge">Oculto</span>
                        @elseif ($e->reserva_online)<span class="badge ok">Reserva aberta</span>
                        @else<span class="badge warn">{{ $e->motivo_sem_reserva ?: 'Só vitrine' }}</span>@endif
                    </td>
                    <td class="right"><a class="btn btn-sm" href="{{ route('reservas-online.espacos.edit', $e) }}"><x-icon name="pencil" /> Editar</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</x-layout>
