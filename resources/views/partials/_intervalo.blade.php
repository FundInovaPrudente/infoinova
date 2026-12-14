{{-- Seleção de vários dias seguidos (ex.: evento de 3 dias). Usado nos formulários de reserva. --}}
@php $maxDias = config('infoinova.reserva_online.max_datas', 31); @endphp
<div class="range-box" data-range data-max="{{ $maxDias }}" hidden>
    <div class="range-head">
        <b>Vários dias seguidos</b>
        <span class="small muted">Usa o mesmo período/horário da primeira data para todos os dias.</span>
    </div>
    <div class="range-fields">
        <label><span class="label">Primeiro dia</span><input type="date" class="input" data-range-de min="{{ $minData ?? '' }}"></label>
        <label><span class="label">Último dia</span><input type="date" class="input" data-range-ate min="{{ $minData ?? '' }}"></label>
        <label class="check small" style="align-self:end;padding-bottom:9px"><input type="checkbox" data-range-uteis> Pular sábados e domingos</label>
    </div>
    <div class="range-preview small" data-range-preview>Escolha o primeiro e o último dia.</div>
    <div class="range-actions">
        <button type="button" class="btn btn-sm btn-ghost" data-range-close>Cancelar</button>
        <button type="button" class="btn btn-sm btn-primary" data-range-apply disabled>Usar estes dias</button>
    </div>
</div>
