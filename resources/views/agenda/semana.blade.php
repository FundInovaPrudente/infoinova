<x-layout title="Agenda">
    <x-page-head title="Agenda" :sub="$inicio->format('d/m').' a '.$fim->format('d/m/Y')">
        @include('agenda._filtros')
    </x-page-head>

    <div class="card">
        <div class="week">
            @foreach ($dias as $d)
                <div @class(['week-day', 'today' => $d->isToday()])>
                    <h4><span>{{ ucfirst($d->translatedFormat('D')) }}</span> <b>{{ $d->format('d') }}</b></h4>
                    @forelse ($itens[$d->toDateString()] ?? [] as $item)
                        @include('agenda._slot', ['mostrarSala' => true])
                    @empty
                        <div class="small muted" style="padding:0 2px">—</div>
                    @endforelse
                </div>
            @endforeach
        </div>
    </div>
</x-layout>
