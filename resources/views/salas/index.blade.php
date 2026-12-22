<x-layout title="Salas">
    <x-page-head title="Salas" sub="As salas oferecidas para reserva têm uma chave para habilitar ou desabilitar">
        <x-slot:actions>
            <div class="tabs">
                <a href="{{ route('salas.index') }}" @class(['active' => ! request('bloco') && ! request('situacao')])>Todas</a>
                @foreach ($blocos as $b)
                    <a href="{{ route('salas.index', ['bloco' => $b]) }}" @class(['active' => request('bloco') === $b])>{{ mb_convert_case(mb_strtolower($b), MB_CASE_TITLE) }}</a>
                @endforeach
                <a href="{{ route('salas.index', ['situacao' => 'desabilitadas']) }}" @class(['active' => request('situacao') === 'desabilitadas'])>Desabilitadas</a>
            </div>
            <a class="btn btn-primary" href="{{ route('salas.create') }}"><x-icon name="plus" /> Nova sala</a>
        </x-slot:actions>
    </x-page-head>

    <div class="rooms">
        @forelse ($salas as $s)
            <div @class(['card room-card', 'off' => ! $s->disponivel])>
                <div style="display:flex;justify-content:space-between;gap:8px;align-items:start">
                    <div>
                        <h3><a href="{{ route('salas.show', $s) }}">{{ $s->nome }}</a></h3>
                        <div class="small muted">{{ mb_convert_case(mb_strtolower($s->localizacao ?? ''), MB_CASE_TITLE) }}</div>
                    </div>
                    @unless ($s->disponivel)<x-status valor="indisponivel" />@endunless
                </div>
                <div class="room-facts">
                    <span><b>{{ $s->capacidade ?? '—' }}</b> lugares</span>
                    <span><b>{{ $s->proximas }}</b> datas futuras</span>
                </div>
                @if ($s->recursos())
                    <div class="chips">@foreach ($s->recursos() as $r)<span class="chip">{{ $r }}</span>@endforeach</div>
                @endif
                @if ($s->preco)<div class="small mono" style="color:var(--ink-2)">{{ $s->preco }}</div>@endif
                @if (! $s->disponivel && $s->aviso_indisponivel)<div class="room-off-note">{{ $s->aviso_indisponivel }}</div>@endif
                @if ($s->reservavel)
                    <div class="room-foot">
                        @include('salas._disponibilidade', ['sala' => $s, 'futuras' => $s->proximas])
                    </div>
                @endif
            </div>
        @empty
            <div class="card card-body muted">Nenhuma sala desabilitada.</div>
        @endforelse
    </div>
</x-layout>
