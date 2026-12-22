@php
    $passo = $visao === 'semana' ? 7 : 1;
    $q = fn ($d) => array_filter(['data' => $d, 'visao' => $visao === 'semana' ? 'semana' : null, 'sala' => $salaId]);
@endphp
<x-slot:actions>
    <div class="tabs">
        <a href="{{ route('agenda', array_filter(['data' => $dia->toDateString(), 'sala' => $salaId])) }}" @class(['active' => $visao === 'dia'])>Dia</a>
        <a href="{{ route('agenda', array_filter(['data' => $dia->toDateString(), 'visao' => 'semana', 'sala' => $salaId])) }}" @class(['active' => $visao === 'semana'])>Semana</a>
    </div>
    <form class="day-nav" method="GET" data-autosubmit>
        <input type="hidden" name="visao" value="{{ $visao }}">
        <select name="sala" class="select" style="width:200px;height:34px">
            <option value="">Todas as salas</option>
            @foreach ($salas as $s)<option value="{{ $s->id }}" @selected($salaId == $s->id)>{{ $s->nome }}{{ $s->st_disponibilidade ? '' : ' (desabilitada)' }}</option>@endforeach
        </select>
        <a class="btn btn-icon" href="{{ route('agenda', $q($dia->copy()->subDays($passo)->toDateString())) }}"><x-icon name="chevron-left" /></a>
        <input type="date" name="data" value="{{ $dia->toDateString() }}" class="input date-input">
        <a class="btn btn-icon" href="{{ route('agenda', $q($dia->copy()->addDays($passo)->toDateString())) }}"><x-icon name="chevron-right" /></a>
        <a class="btn" href="{{ route('agenda', $q(null)) }}">Hoje</a>
    </form>
    @if (auth()->user()->pode('reservas'))
        <a class="btn btn-primary" href="{{ route('reservas.create', ['data' => $dia->toDateString()]) }}"><x-icon name="plus" /> Nova reserva</a>
    @endif
</x-slot:actions>
