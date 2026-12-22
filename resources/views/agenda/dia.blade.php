<x-layout title="Agenda">
    <x-page-head title="Agenda" :sub="ucfirst($dia->translatedFormat('l, j \d\e F'))">
        @include('agenda._filtros')
    </x-page-head>

    <div class="card">
        <div class="card-head">
            <h2>Ocupação das salas</h2>
            <div class="chips small">
                <span class="slot" style="margin:0;padding:1px 8px">Reserva</span>
                <span class="slot pendente" style="margin:0;padding:1px 8px">Pagamento pendente</span>
                <span class="slot visita" style="margin:0;padding:1px 8px">Visita</span>
                <span class="slot cancelled" style="margin:0;padding:1px 8px">Cancelada</span>
            </div>
        </div>
        <div class="room-map-wrap">
            <table class="room-map">
                <thead>
                    <tr><th style="width:230px">Sala</th><th>Manhã <span class="mono">08–12h</span></th><th>Tarde <span class="mono">13–18h</span></th><th>Noite <span class="mono">19–22h</span></th></tr>
                </thead>
                <tbody>
                    @foreach ($linhas as $sala)
                        <tr>
                            <td class="room">
                                <div style="font-weight:500">{{ $sala->nome }}</div>@unless ($sala->st_disponibilidade)<span class="badge bad" style="margin:3px 0">Desabilitada</span>@endunless
                                <div class="small muted">{{ $sala->localizacao }}{{ $sala->capacidade ? ' · '.$sala->capacidade.' lugares' : '' }}</div>
                            </td>
                            @foreach (['manha', 'tarde', 'noite'] as $turno)
                                <td>
                                    @foreach ($porSala[$sala->id][$turno] ?? [] as $item)
                                        @include('agenda._slot')
                                    @endforeach
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                    @if ($semSala && ! $salaId)
                        <tr>
                            <td class="room"><div style="font-weight:500">Sem sala definida</div><div class="small muted">Visitas e outros</div></td>
                            @foreach (['manha', 'tarde', 'noite'] as $turno)
                                <td>@foreach ($semSala[$turno] ?? [] as $item) @include('agenda._slot') @endforeach</td>
                            @endforeach
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>
</x-layout>
