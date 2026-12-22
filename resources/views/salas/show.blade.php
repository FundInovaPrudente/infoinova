@php use App\Support\Formata; @endphp
<x-layout :title="$sala->nome">
    <x-page-head :title="$sala->nome" :sub="$sala->localizacao" :crumbs="['Salas' => route('salas.index')]">
        <x-slot:actions>
            <a class="btn" href="{{ route('agenda', ['sala' => $sala->id, 'visao' => 'semana']) }}"><x-icon name="calendar" /> Agenda da sala</a>
            <a class="btn" href="{{ route('salas.edit', $sala) }}"><x-icon name="pencil" /> Editar</a>
            @if ($sala->disponivel)<a class="btn btn-primary" href="{{ route('reservas.create', ['sala' => $sala->id]) }}"><x-icon name="plus" /> Reservar</a>@endif
        </x-slot:actions>
    </x-page-head>

    <div class="stats">
        <div class="stat"><div class="stat-label">Capacidade</div><div class="stat-value">{{ $sala->capacidade ?? '—' }}</div></div>
        <div class="stat"><div class="stat-label">Valor</div><div class="stat-value" style="font-size:18px;padding-top:5px">{{ $sala->preco ?? '—' }}</div></div>
        <div class="stat"><div class="stat-label">Datas usadas em {{ now()->year }}</div><div class="stat-value">{{ $usoAno }}</div></div>
        @if ($sala->reservavel)
            <div class="stat"><div class="stat-label">Reserva</div><div style="padding-top:8px">@include('salas._disponibilidade', ['sala' => $sala, 'futuras' => $futuras])</div></div>
        @endif
    </div>
    @if ($sala->reservavel && ! $sala->disponivel)
        <div class="aviso-sala" style="margin-bottom:16px"><x-icon name="alert" />
            <div><b>Sala desabilitada para reserva.</b> {{ $sala->aviso_indisponivel ? $sala->aviso_indisponivel.'.' : '' }}
                @if ($sala->bloqueio?->created_by)<span style="opacity:.8">Desabilitada por {{ $sala->bloqueio->created_by }} em {{ $sala->bloqueio->created_at?->format('d/m/Y') }}.</span>@endif
                @if ($futuras)<br>Ainda há {{ $futuras }} {{ $futuras == 1 ? 'data reservada' : 'datas reservadas' }} daqui para frente: <a href="{{ route('reservas.index', ['sala' => $sala->id]) }}">ver reservas</a>.@endif
            </div>
        </div>
    @endif

    <div class="split">
        <section class="card">
            <div class="card-head"><h2>Próximos 30 dias</h2></div>
            @forelse ($proximas as $item)
                @if ($loop->first)<ul class="timeline">@endif
                <li class="tl-item">
                    <div class="tl-time">{{ Formata::data($item->data, 'd/m') }}<span>{{ $item->inicio }}–{{ $item->fim }}</span></div>
                    <div><a class="tl-title" href="{{ $item->url }}">{{ $item->titulo }}</a><div class="tl-meta">{{ $item->responsavel }}</div></div>
                    <div>@if ($item->pagamento === 'pendente')<x-status valor="pendente" />@endif</div>
                </li>
                @if ($loop->last)</ul>@endif
            @empty
                <x-empty icon="calendar">Sem reservas nos próximos 30 dias.</x-empty>
            @endforelse
        </section>
        <section class="card">
            <div class="card-head"><h2>Estrutura</h2></div>
            <div class="card-body">
                <dl class="dl" style="grid-template-columns:120px 1fr">
                    <dt>Cadeiras</dt><dd>{{ $sala->qtd_cadeiras ?? '—' }}</dd>
                    <dt>Mesas</dt><dd>{{ $sala->qtd_mesas ?? '—' }}</dd>
                    <dt>Computadores</dt><dd>{{ $sala->qtd_computadores ?? '—' }}</dd>
                    <dt>Caixas de som</dt><dd>{{ $sala->qtd_caixa_som ?? '—' }}</dd>
                    <dt>Iluminação</dt><dd>{{ ucfirst($sala->iluminacao ?? '—') }}</dd>
                </dl>
                @if ($sala->recursos())<div class="divider"></div><div class="chips">@foreach ($sala->recursos() as $r)<span class="chip">{{ $r }}</span>@endforeach</div>@endif
                @if ($sala->observacoes)<div class="divider"></div><p class="text-block">{{ $sala->observacoes }}</p>@endif
            </div>
        </section>
    </div>
</x-layout>
