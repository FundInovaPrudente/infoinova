<x-dynamic-component :component="auth()->check() ? 'layout' : 'publico'" title="Espaços para reserva">
    <div class="hero">
        <div>
            <h1>Reserve um espaço da Inova</h1>
            <p>Escolha a sala, veja os horários livres e faça a pré-reserva na hora. O pagamento é por Pix e, assim que confirmado, a reserva entra na agenda.</p>
        </div>
        <div class="steps">
            <span class="step"><b>1</b> Escolha o espaço</span>
            <span class="step"><b>2</b> Datas e horários</span>
            <span class="step"><b>3</b> Pague via Pix</span>
            <span class="step"><b>4</b> Confirmada</span>
        </div>
    </div>

    @if ($pedidoAberto)
        <a href="{{ route('reservar.show', $pedidoAberto) }}" class="card card-body open-order" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:18px">
            <span><span class="kind">Pedido em aberto · {{ $pedidoAberto->codigo }}</span><br><b>{{ $pedidoAberto->espacos_nomes }}</b> <span class="muted small">— escolha um espaço abaixo para somar ao pedido com as mesmas datas.</span></span>
            <span class="btn btn-sm">Ver pedido e pagar</span>
        </a>
    @endif

    <div class="spaces">
        @foreach ($espacos as $e)
            <a href="{{ route('reservar.espaco', $e) }}" class="card space-card">
                <div class="space-photo">
                    @if ($e->fotos_url)
                        <img src="{{ $e->fotos_url[0] }}" alt="{{ $e->nome }}" loading="lazy">
                    @else
                        <div class="noimg">Foto em breve</div>
                    @endif
                    @if ($e->capacidade)<span class="badge plain" style="background:#fff;color:var(--ink)">{{ $e->capacidade }}</span>@endif
                </div>
                <div class="space-body">
                    <h3>{{ $e->nome }}</h3>
                    <p>{{ $e->descricao }}</p>
                    <div class="space-meta">
                        @if ($e->temOpcoes())
                            <span class="price" style="font-size:13px">{{ $e->preco }}</span>
                        @else
                            <span class="price">{{ \App\Support\Formata::moeda((float) $e->valor) }} <small>{{ $e->cobranca === 'hora' ? 'por hora' : 'por período' }}</small></span>
                        @endif
                        @if ($e->podeReservar())
                            <span class="btn btn-primary btn-sm">Reservar</span>
                        @else
                            <span @class(['badge', 'bad' => $e->indisponivel, 'plain' => ! $e->indisponivel])>{{ $e->aviso_sem_reserva }}</span>
                        @endif
                    </div>
                </div>
            </a>
        @endforeach
    </div>
</x-dynamic-component>
