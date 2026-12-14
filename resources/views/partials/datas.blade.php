{{-- Linhas de datas. $datas: coleção de DataAgenda; $modo: 'reserva' ou 'visita'; $salas (visita) --}}
@php
    $linhas = old('datas') ? collect(old('datas'))->map(fn ($d) => (object) $d) : $datas->map(fn ($d) => (object) [
        'id' => $d->id, 'data' => $d->data?->toDateString(), 'periodo' => $d->periodo,
        'horario_inicio' => $d->horario_inicio ? substr($d->horario_inicio, 0, 5) : null,
        'horario_termino' => $d->horario_termino ? substr($d->horario_termino, 0, 5) : null,
        'cancelada' => $d->st_cancelamento === 'SIM', 'sala_id' => $d->sala_id,
    ]);
@endphp
<div data-date-rows class="col-12">
    <div class="date-rows">
        @foreach ($linhas as $k => $d)
            @include('partials._data-linha', ['k' => $k, 'd' => $d])
        @endforeach
    </div>
    @foreach ($errors->get('datas*') as $campo => $msgs)
        @foreach ($msgs as $m)<div class="field"><div class="error">{{ $m }}</div></div>@endforeach
    @endforeach
    <div class="actions" style="margin-top:10px">
        <button type="button" class="btn btn-sm" data-add-date><x-icon name="plus" /> Adicionar data</button>
        <button type="button" class="btn btn-sm" data-range-open><x-icon name="calendar" /> Vários dias seguidos</button>
    </div>
    @include('partials._intervalo')
    <template>@include('partials._data-linha', ['k' => '__i__', 'd' => (object) []])</template>
</div>
