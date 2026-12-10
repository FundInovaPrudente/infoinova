{{-- "Quer reservar mais algum espaço?" — $ro, $sugestoes --}}
@php
    use App\Support\Formata;
    $quando = $ro->datas->map(fn ($d) => $d->data->format('d/m').' '.($d->periodo_label ? mb_strtolower($d->periodo_label) : str_replace(' – ', '–', $d->horario)))->join(', ');
    $destaque = session('novo_pedido');
@endphp
<section @class(['card', 'upsell', 'upsell-hl' => $destaque]) id="mais-espacos">
    <div class="card-head">
        <h2>Quer reservar mais algum espaço?</h2>
        <span class="hint">Mesmos dados e horários: {{ $quando }}</span>
    </div>
    <div class="card-body">
        <p class="small muted" style="margin-bottom:12px">Ideal para visitas técnicas e eventos que usam vários ambientes (ex.: Auditório + Espaço Coffee). Tudo fica no mesmo pedido e é pago com um Pix só.</p>
        <div class="upsell-grid">
            @foreach ($sugestoes->reject(fn ($s) => $s->ja_no_pedido && ! $s->livre) as $s)
                <div @class(['upsell-item', 'off' => ! $s->livre])>
                    <div class="upsell-photo">@if ($s->espaco->fotos_url)<img src="{{ $s->espaco->fotos_url[0] }}" alt="" loading="lazy">@endif</div>
                    <div class="upsell-body">
                        <b>{{ $s->espaco->nome }}</b>
                        <span class="small muted">{{ $s->espaco->capacidade ?: ($s->espaco->cobranca === 'hora' ? 'por hora' : 'por período') }}</span>
                        <div class="upsell-foot">
                            @if ($s->livre)
                                <span class="mono small nowrap" style="color:var(--accent);font-weight:600">+ {{ Formata::moeda($s->valor) }}</span>
                                <form method="POST" action="{{ route('reservar.itens.store', $ro) }}">
                                    @csrf <input type="hidden" name="espaco" value="{{ $s->espaco->slug }}">
                                    <button class="btn btn-sm {{ $s->ja_no_pedido ? '' : 'btn-primary' }}" title="{{ $s->ja_no_pedido ? 'Adicionar mais uma sala deste tipo' : 'Adicionar ao pedido' }}"><x-icon name="plus" /> {{ $s->ja_no_pedido ? 'Outra sala' : 'Adicionar' }}</button>
                                </form>
                            @else
                                <span class="small" style="color:var(--bad)">{{ $s->ja_no_pedido ? 'Já no pedido' : $s->motivo }}</span>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
