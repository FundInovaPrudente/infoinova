<a href="{{ $item->url }}" @class(['slot', 'visita' => $item->tipo === 'visita', 'pendente' => $item->pagamento === 'pendente' && ! $item->cancelada, 'cancelled' => $item->cancelada]) title="{{ $item->titulo }} — {{ $item->responsavel }}">
    <small>{{ $item->inicio }}–{{ $item->fim }}{{ isset($mostrarSala) && $item->sala ? ' · '.$item->sala : '' }}</small>
    {{ \Illuminate\Support\Str::limit($item->titulo, 60) }}
</a>
