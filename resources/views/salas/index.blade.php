<x-layout title="Salas">
    <x-page-head title="Salas" sub="Espaços disponíveis para reserva">
        <x-slot:actions>
            <div class="tabs">
                <a href="{{ route('salas.index') }}" @class(['active' => ! request('bloco')])>Todas</a>
                @foreach ($blocos as $b)
                    <a href="{{ route('salas.index', ['bloco' => $b]) }}" @class(['active' => request('bloco') === $b])>{{ mb_convert_case(mb_strtolower($b), MB_CASE_TITLE) }}</a>
                @endforeach
            </div>
            <a class="btn btn-primary" href="{{ route('salas.create') }}"><x-icon name="plus" /> Nova sala</a>
        </x-slot:actions>
    </x-page-head>

    <div class="rooms">
        @foreach ($salas as $s)
            <a href="{{ route('salas.show', $s) }}" class="card room-card">
                <div style="display:flex;justify-content:space-between;gap:8px;align-items:start">
                    <div>
                        <h3>{{ $s->nome }}</h3>
                        <div class="small muted">{{ mb_convert_case(mb_strtolower($s->localizacao ?? ''), MB_CASE_TITLE) }}</div>
                    </div>
                    @unless ($s->st_disponibilidade)<x-status valor="indisponivel" />@endunless
                </div>
                <div class="room-facts">
                    <span><b>{{ $s->capacidade ?? '—' }}</b> lugares</span>
                    <span><b>{{ $s->proximas }}</b> datas futuras</span>
                </div>
                @if ($s->recursos())
                    <div class="chips">@foreach ($s->recursos() as $r)<span class="chip">{{ $r }}</span>@endforeach</div>
                @endif
                @if ($s->preco)<div class="small mono" style="margin-top:auto;color:var(--ink-2)">{{ $s->preco }}</div>@endif
            </a>
        @endforeach
    </div>
</x-layout>
