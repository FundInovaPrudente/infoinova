@props(['estado'])
@php [$label, $cor] = config('infoinova.patrimonio_estados.'.$estado) ?? [ucfirst((string) $estado), '']; @endphp
<span {{ $attributes->class(['badge', $cor]) }}>{{ $label }}</span>
