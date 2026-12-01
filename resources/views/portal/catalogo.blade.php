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
                        <span class="price">{{ \App\Support\Formata::moeda((float) $e->valor) }} <small>{{ $e->cobranca === 'hora' ? 'por hora' : 'por período' }}</small></span>
                        @if ($e->podeReservar())
                            <span class="btn btn-primary btn-sm">Reservar</span>
                        @else
                            <span class="badge plain">{{ $e->motivo_sem_reserva ?: 'Indisponível online' }}</span>
                        @endif
                    </div>
                </div>
            </a>
        @endforeach
    </div>
</x-dynamic-component>
