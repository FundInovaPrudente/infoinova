@props(['name', 'label' => null, 'options' => [], 'value' => null, 'col' => 'col-6', 'placeholder' => null, 'help' => null])
@php $atual = (string) old($name, $value); @endphp
<div class="field {{ $col }} @error($name) has-error @enderror">
    @if ($label)<label for="f_{{ $name }}">{{ $label }}</label>@endif
    <select id="f_{{ $name }}" name="{{ $name }}" {{ $attributes->merge(['class' => 'select']) }}>
        @if ($placeholder !== null)<option value="">{{ $placeholder }}</option>@endif
        @foreach ($options as $k => $v)
            <option value="{{ $k }}" @selected($atual !== '' && $atual === (string) $k)>{{ $v }}</option>
        @endforeach
    </select>
    @if ($help)<div class="help">{{ $help }}</div>@endif
    @error($name)<div class="error">{{ $message }}</div>@enderror
</div>
