@props(['usado', 'limite', 'rotulo' => null, 'grande' => false])
@php
    $pct = $limite ? min(100, round($usado / $limite * 100)) : 0;
    $nivel = $usado > $limite ? 'bad' : ($usado >= $limite * 0.8 ? 'warn' : 'ok');
    $resta = max(0, $limite - $usado);
@endphp
<div {{ $attributes->class(['cota', 'cota-'.$nivel, 'cota-lg' => $grande]) }}>
    <div class="cota-top">
        @if ($rotulo)<span class="cota-label">{{ $rotulo }}</span>@endif
        <span class="cota-num"><b>{{ $usado }}</b>/{{ $limite }}</span>
    </div>
    <div class="cota-bar"><span style="width:{{ $pct }}%"></span></div>
    @if ($grande)
        <div class="cota-sub">{{ $usado > $limite ? 'Passou '.($usado - $limite).' do limite' : ($resta == 1 ? 'Resta 1 folha' : 'Restam '.$resta.' folhas') }}</div>
    @endif
</div>
