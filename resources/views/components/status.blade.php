@props(['valor'])
@php
$mapa = [
    'confirmado' => ['ok', 'Confirmado'], 'isento' => ['info', 'Isento'], 'pendente' => ['warn', 'Pendente'],
    'aguardando' => ['warn', 'Aguardando'], 'em_andamento' => ['info', 'Em andamento'],
    'concluida' => ['ok', 'Concluída'], 'cancelada' => ['bad', 'Cancelada'], 'cancelado' => ['bad', 'Cancelado'],
    'ativo' => ['ok', 'Ativo'], 'inativo' => ['', 'Inativo'], 'disponivel' => ['ok', 'Disponível'], 'indisponivel' => ['bad', 'Indisponível'],
];
[$classe, $texto] = $mapa[$valor] ?? ['', ucfirst((string) $valor)];
@endphp
<span {{ $attributes->class(['badge', $classe]) }}>{{ $texto }}</span>
