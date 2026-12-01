@php
    $cfg = config('infoinova.reserva_online');
    $horas = [];
    for ($t = strtotime($cfg['abre']); $t <= strtotime($cfg['fecha']); $t += 1800) { $horas[] = date('H:i', $t); }
@endphp
<div class="res-row" data-row>
    <div>
        <label class="label">Data</label>
        <input type="date" name="datas[{{ $k }}][data]" value="{{ $l['data'] ?? '' }}" min="{{ today()->toDateString() }}" class="input" data-date required>
    </div>
    <div>
        @if ($espaco->cobranca === 'periodo')
            <span class="label">Período</span>
            <div class="periods">
                @foreach (config('infoinova.periodos') as $p => $info)
                    <label class="period">
                        <input type="radio" name="datas[{{ $k }}][periodo]" value="{{ $p }}" data-unid="{{ \App\Support\ReservaOnlineServico::UNIDADES_PERIODO[$p] }}" data-inicio="{{ $info['inicio'] }}" @checked(($l['periodo'] ?? '') === $p)>
                        <span>{{ $info['label'] }}<small>{{ str_replace(':00', 'h', $info['inicio']) }}–{{ str_replace(':00', 'h', $info['fim']) }}</small></span>
                    </label>
                @endforeach
            </div>
        @else
            <span class="label">Horário</span>
            <div class="hours">
                <select name="datas[{{ $k }}][horario_inicio]" class="select" data-ini>
                    <option value="">Início</option>
                    @foreach (array_slice($horas, 0, -2) as $h)<option @selected(($l['horario_inicio'] ?? '') === $h)>{{ $h }}</option>@endforeach
                </select>
                <span class="muted">até</span>
                <select name="datas[{{ $k }}][horario_termino]" class="select" data-fim>
                    <option value="">Término</option>
                    @foreach (array_slice($horas, 2) as $h)<option @selected(($l['horario_termino'] ?? '') === $h)>{{ $h }}</option>@endforeach
                </select>
            </div>
        @endif
        <div class="busy" data-busy>Escolha a data para ver os horários livres.</div>
    </div>
    <div style="display:flex;flex-direction:column;align-items:end;gap:4px">
        <button type="button" class="btn btn-ghost btn-sm btn-icon" data-remove-row title="Remover data"><x-icon name="x" /></button>
        <span class="row-price" data-row-price></span>
    </div>
</div>
