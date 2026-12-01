@props(['title', 'sub' => null, 'crumbs' => []])
<div class="page-head">
    <div>
        @if ($crumbs)
            <div class="crumb">
                @foreach ($crumbs as $label => $url)
                    @unless ($loop->first)<span>/</span>@endunless
                    <a href="{{ $url }}">{{ $label }}</a>
                @endforeach
            </div>
        @endif
        <h1>{{ $title }}</h1>
        @if ($sub)<p class="sub">{{ $sub }}</p>@endif
    </div>
    @isset($actions)<div class="actions">{{ $actions }}</div>@endisset
</div>
