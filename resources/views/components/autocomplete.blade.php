@props(['name', 'label' => null, 'url', 'value' => null, 'text' => null, 'col' => 'col-6', 'placeholder' => 'Digite para buscar…', 'depends' => null, 'help' => null])
@php
    $atual = old($name, $value);
    $texto = old($name.'_texto', $atual ? $text : '');
@endphp
<div class="field {{ $col }} @error($name) has-error @enderror">
    @if ($label)<label for="f_{{ $name }}_texto">{{ $label }}</label>@endif
    <div class="ac" data-ac="{{ $url }}" @if($depends) data-ac-depends="{{ $depends }}" @endif>
        <input type="hidden" name="{{ $name }}" id="f_{{ $name }}" value="{{ $atual }}">
        <input type="text" name="{{ $name }}_texto" id="f_{{ $name }}_texto" class="input" value="{{ $texto }}" placeholder="{{ $placeholder }}" autocomplete="off" {{ $attributes }}>
    </div>
    @if ($help)<div class="help">{{ $help }}</div>@endif
    @error($name)<div class="error">{{ $message }}</div>@enderror
</div>
