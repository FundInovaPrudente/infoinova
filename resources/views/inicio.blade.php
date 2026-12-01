@php
    use App\Support\Formata;
    $anterior = $dia->copy()->subDay()->toDateString();
    $proximo = $dia->copy()->addDay()->toDateString();
    $ehHoje = $dia->isToday();
    $saudacao = now()->hour < 12 ? 'Bom dia' : (now()->hour < 18 ? 'Boa tarde' : 'Boa noite');
@endphp
<x-layout title="Início">
    <x-page-head :title="$saudacao.', '.auth()->user()->primeiro_nome" :sub="ucfirst($dia->translatedFormat('l, j \d\e F \d\e Y'))">
        <x-slot:actions>
            <form class="day-nav" method="GET">
                <a class="btn btn-icon" href="?data={{ $anterior }}" aria-label="Dia anterior"><x-icon name="chevron-left" /></a>
                <input type="date" name="data" value="{{ $dia->toDateString() }}" class="input date-input" onchange="this.form.submit()">
                <a class="btn btn-icon" href="?data={{ $proximo }}" aria-label="Próximo dia"><x-icon name="chevron-right" /></a>
                @unless ($ehHoje)<a class="btn" href="{{ route('inicio') }}">Hoje</a>@endunless
            </form>
        </x-slot:actions>
    </x-page-head>

    <div class="stats">
        <div class="stat"><span class="stat-ic c-green"><x-icon name="clipboard" /></span><div><div class="stat-label">Reservas no dia</div><div class="stat-value">{{ $numeros['reservas'] }}</div></div></div>
        <div class="stat"><span class="stat-ic c-orange"><x-icon name="door" /></span><div><div class="stat-label">Salas em uso</div><div class="stat-value">{{ $numeros['salas'] }}</div></div></div>
        @if (auth()->user()->pode('afastamentos'))
            <div class="stat"><span class="stat-ic c-red"><x-icon name="user-off" /></span><div><div class="stat-label">Colaboradores afastados</div><div class="stat-value">{{ $afastados->count() }}</div></div></div>
        @endif
        <div class="stat"><span class="stat-ic c-violet"><x-icon name="megaphone" /></span><div><div class="stat-label">Eventos na semana</div><div class="stat-value">{{ $numeros['eventos'] }}</div></div></div>
        @if (auth()->user()->pode('reservas'))
            <div class="stat"><span class="stat-ic c-orange"><x-icon name="clock" /></span><div><div class="stat-label">Pagamentos pendentes</div><a href="{{ route('reservas.index', ['pagamento' => 'pendente', 'quando' => 'futuras']) }}" class="stat-value" style="display:block">{{ $numeros['pendentes'] }}</a></div></div>
        @endif
        @if (! is_null($numeros['online']))
            <div class="stat"><span class="stat-ic c-blue"><x-icon name="inbox" /></span><div><div class="stat-label">Reservas online para conferir</div><a href="{{ route('reservas-online.index') }}" class="stat-value" style="display:block">{{ $numeros['online'] }}</a></div></div>
        @endif
    </div>

    <div class="split">
        <section class="card">
            <div class="card-head">
                <h2>Agenda do dia</h2>
                <div class="actions">
                    @if (auth()->user()->pode('agenda'))
                        <a class="btn btn-sm btn-ghost" href="{{ route('agenda', ['data' => $dia->toDateString()]) }}">Mapa de salas</a>
                    @endif
                    @if (auth()->user()->pode('reservas'))
                        <a class="btn btn-sm" href="{{ route('reservas.create', ['data' => $dia->toDateString()]) }}"><x-icon name="plus" /> Reserva</a>
                    @endif
                </div>
            </div>
            @forelse ($agenda as $item)
                @if ($loop->first)<ul class="timeline">@endif
                <li @class(['tl-item', 'cancelled' => $item->cancelada])>
                    <div class="tl-time">{{ str_replace(':', 'h', $item->inicio) }}<span>{{ str_replace(':', 'h', $item->fim) }}</span></div>
                    <div style="min-width:0">
                        <a href="{{ $item->url }}" class="tl-title">{{ $item->titulo }}</a>
                        <div class="tl-meta">
                            @if ($item->sala)<span>{{ $item->sala }}</span>@endif
                            @if ($item->responsavel)<span class="dot">{{ $item->responsavel }}</span>@endif
                        </div>
                    </div>
                    <div>
                        @if ($item->cancelada)
                            <x-status valor="cancelado" />
                        @elseif ($item->tipo === 'visita')
                            <span class="badge violet">Visita</span>
                        @elseif ($item->pagamento === 'pendente')
                            <x-status valor="pendente" />
                        @endif
                    </div>
                </li>
                @if ($loop->last)</ul>@endif
            @empty
                <x-empty icon="calendar">Nada agendado para este dia.</x-empty>
            @endforelse
        </section>

        @if (auth()->user()->pode('afastamentos'))
        <section class="card">
            <div class="card-head">
                <h2>Afastados</h2>
                <span class="hint">{{ $afastados->count() }} {{ $afastados->count() == 1 ? 'pessoa' : 'pessoas' }}</span>
            </div>
            @forelse ($afastados as $a)
                @if ($loop->first)<ul class="people">@endif
                <li>
                    <x-avatar :usuario="$a->usuario" />
                    <div class="person-text" style="flex:1">
                        <a href="{{ route('afastamentos.show', $a) }}" class="primary" style="font-weight:500">{{ $a->usuario?->nome_exibicao }}</a>
                        <div class="small muted">
                            {{ mb_convert_case(mb_strtolower($a->tipo?->categoria), MB_CASE_TITLE) }}
                            @if ($a->tipo_afastamento_id == config('infoinova.tipo_abono_id'))
                                @php $n = $abonosNoAno[$a->usuario_id] ?? 0; @endphp
                                · {{ $n }} {{ $n == 1 ? 'abono' : 'abonos' }} em {{ $dia->year }}
                            @elseif ($a->data_termino && ! $a->data_termino->equalTo($a->data_inicio))
                                · até {{ $a->data_termino->format('d/m') }}
                            @endif
                        </div>
                    </div>
                </li>
                @if ($loop->last)</ul>@endif
            @empty
                <x-empty icon="users">Ninguém afastado neste dia.</x-empty>
            @endforelse
        </section>
        @endif
    </div>
</x-layout>
