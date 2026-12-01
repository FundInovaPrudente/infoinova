@props(['name', 'label' => null, 'value' => null, 'col' => 'col-12', 'rows' => 4])
<div class="field {{ $col }} @error($name) has-error @enderror">
    @if ($label)<label for="f_{{ $name }}">{{ $label }}</label>@endif
    <textarea id="f_{{ $name }}" name="{{ $name }}" rows="{{ $rows }}" {{ $attributes->merge(['class' => 'textarea']) }}>{{ old($name, $value) }}</textarea>
    @error($name)<div class="error">{{ $message }}</div>@enderror
</div>
