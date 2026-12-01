<x-layout title="Afastamentos">
    <x-page-head title="Afastamentos" :sub="ucfirst(today()->translatedFormat('l, j \d\e F'))">
        <x-slot:actions>@include('afastamentos._tabs')</x-slot:actions>
    </x-page-head>
    <div class="grid-2">
        <section class="card">
            <div class="card-head"><h2>Afastados hoje</h2><span class="hint">{{ $atuais->count() }}</span></div>
            @forelse ($atuais as $a)
                @if ($loop->first)<ul class="people">@endif
                <li>
                    <x-avatar :usuario="$a->usuario" />
                    <div class="person-text" style="flex:1">
                        <a class="primary" style="font-weight:500" href="{{ route('afastamentos.show', $a) }}">{{ $a->usuario?->nome_exibicao }}</a>
                        <div class="small muted">{{ $a->tipo?->categoria }}</div>
                    </div>
                    <div class="small mono right muted nowrap">{{ $a->data_inicio->format('d/m') }}@if($a->data_termino && ! $a->data_termino->equalTo($a->data_inicio)) – {{ $a->data_termino->format('d/m') }}@endif<div>{{ $a->duracao }}</div></div>
                </li>
                @if ($loop->last)</ul>@endif
            @empty
                <x-empty icon="users">Ninguém afastado hoje.</x-empty>
            @endforelse
        </section>
        <section class="card">
            <div class="card-head"><h2>Próximos 14 dias</h2><span class="hint">{{ $proximos->count() }}</span></div>
            @forelse ($proximos as $a)
                @if ($loop->first)<ul class="people">@endif
                <li>
                    <x-avatar :usuario="$a->usuario" size="sm" />
                    <div class="person-text" style="flex:1">
                        <a class="primary" href="{{ route('afastamentos.show', $a) }}">{{ $a->usuario?->nome_exibicao }}</a>
                        <div class="small muted">{{ $a->tipo?->categoria }}</div>
                    </div>
                    <div class="small mono right muted nowrap">{{ $a->data_inicio->format('d/m') }}<div>{{ $a->duracao }}</div></div>
                </li>
                @if ($loop->last)</ul>@endif
            @empty
                <x-empty icon="calendar">Nenhum afastamento programado.</x-empty>
            @endforelse
        </section>
    </div>
</x-layout>
