@php $periodosOpt = collect(config('infoinova.periodos'))->map(fn ($p) => $p['label']); @endphp
<div @class(['date-row', 'is-cancelled' => ! empty($d->cancelada)])>
    <input type="hidden" name="datas[{{ $k }}][id]" value="{{ $d->id ?? '' }}">
    <input type="date" name="datas[{{ $k }}][data]" value="{{ $d->data ?? '' }}" class="input" required aria-label="Data">
    @if ($modo === 'reserva')
        <select name="datas[{{ $k }}][periodo]" class="select" data-periodo data-field="periodo" aria-label="Período">
            <option value="">Horário livre</option>
            @foreach ($periodosOpt as $val => $label)<option value="{{ $val }}" @selected(($d->periodo ?? '') === $val)>{{ $label }}</option>@endforeach
        </select>
    @else
        <select name="datas[{{ $k }}][sala_id]" class="select" data-field="sala_id" aria-label="Sala">
            <option value="">Sem sala</option>
            @foreach ($salas as $s)<option value="{{ $s->id }}" @selected(($d->sala_id ?? '') == $s->id)>{{ $s->nome }}{{ $s->st_disponibilidade ? '' : ' — desabilitada' }}</option>@endforeach
        </select>
    @endif
    <input type="time" name="datas[{{ $k }}][horario_inicio]" value="{{ $d->horario_inicio ?? '' }}" class="input" data-hora data-field="horario_inicio" aria-label="Início">
    <input type="time" name="datas[{{ $k }}][horario_termino]" value="{{ $d->horario_termino ?? '' }}" class="input" data-hora data-field="horario_termino" aria-label="Término">
    <label class="check small">
        <input type="checkbox" name="datas[{{ $k }}][cancelada]" value="1" data-cancel @checked(! empty($d->cancelada))> Cancelada
    </label>
    <button type="button" class="btn btn-ghost btn-sm btn-icon" data-remove-date title="Remover data"><x-icon name="x" /></button>
</div>
