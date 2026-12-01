@props(['modalidade'])
@php
    // Cor por modalidade: Mezanino = azul, Sala privativa = roxo, Virtual = verde.
    // Modalidades novas recebem uma cor da lista pelo id.
    $fixas = [15 => 'info', 16 => 'violet', 17 => 'ok'];
    $extras = ['teal', 'warn', 'bad'];
    $cor = $fixas[$modalidade?->id] ?? $extras[($modalidade?->id ?? 0) % count($extras)];
@endphp
@if ($modalidade)
    <span {{ $attributes->class(['badge', $cor]) }}>{{ $modalidade->modalidade }}</span>
@endif
