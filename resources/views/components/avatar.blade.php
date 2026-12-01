@props(['usuario', 'size' => null])
<span {{ $attributes->class(['avatar', $size, 'a'.(($usuario?->id ?? 0) % 6)]) }}>
    @if ($usuario?->foto_url)
        <img src="{{ $usuario->foto_url }}" alt="" loading="lazy" onerror="this.remove()">
    @endif
    {{ $usuario?->iniciais }}
</span>
