@props(['de', 'ate'])
<form method="GET" class="toolbar" data-autosubmit>
    <label class="small muted">De</label><input type="date" name="de" value="{{ $de->toDateString() }}" class="input">
    <label class="small muted">até</label><input type="date" name="ate" value="{{ $ate->toDateString() }}" class="input">
    {{ $slot }}
    <div class="spacer"></div>
    <a class="btn btn-sm" href="{{ request()->fullUrlWithQuery(['formato' => 'csv']) }}"><x-icon name="download" /> Exportar CSV</a>
    <button type="button" class="btn btn-sm" onclick="window.print()"><x-icon name="printer" /> Imprimir</button>
</form>
