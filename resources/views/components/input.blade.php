@props(['name', 'label' => null, 'value' => null, 'type' => 'text', 'col' => 'col-6', 'help' => null])
@php $id = $attributes->get('id', 'f_'.str_replace(['[', ']'], '_', $name)); @endphp
<div class="field {{ $col }} @error($name) has-error @enderror">
    @if ($label)<label for="{{ $id }}">{{ $label }}</label>@endif
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}" {{ $attributes->merge(['class' => 'input']) }}>
    @if ($help)<div class="help">{{ $help }}</div>@endif
    @error($name)<div class="error">{{ $message }}</div>@enderror
</div>
