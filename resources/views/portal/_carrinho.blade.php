{{-- Carrinho do pedido: espaços, subtotais e total. $ro, $podeEditar --}}
@php use App\Support\Formata; @endphp
<section class="card cart">
    <div class="card-head">
        <h2>Seu pedido</h2>
        <span class="hint">{{ $ro->itens->count() }} {{ $ro->itens->count() == 1 ? 'espaço' : 'espaços' }} · mesmas datas e horários</span>
    </div>
    <ul class="cart-list">
        @foreach ($ro->itens as $item)
            <li>
                <div class="cart-thumb">
                    @if ($item->espaco?->fotos_url)<img src="{{ $item->espaco->fotos_url[0] }}" alt="">@endif
                </div>
                <div class="cart-info">
                    <b>{{ $item->espaco?->nome }}</b>
                    @if ($item->opcao_info)<span class="option-tag">{{ $item->opcao_info['nome'] }}</span>@endif
                    <span class="small muted">{{ $item->opcao_info ? '' : $item->sala?->nome.' · ' }}{{ $item->unidades_texto }} × {{ Formata::moeda((float) $item->valor_unitario) }}</span>
                    @if ($podeEditar && $item->espaco?->temOpcoes())
                        @include('portal._trocar-opcao', ['acao' => route('reservar.itens.opcao', [$ro, $item])])
                    @endif
                </div>
                <div class="cart-price mono">{{ Formata::moeda((float) $item->valor_total) }}</div>
                @if ($podeEditar && $ro->itens->count() > 1)
                    <form method="POST" action="{{ route('reservar.itens.destroy', [$ro, $item]) }}" data-confirm="Tirar {{ $item->espaco?->nome }} do pedido?">
                        @csrf @method('DELETE')
                        <button class="btn btn-ghost btn-sm btn-icon" title="Remover do pedido"><x-icon name="x" /></button>
                    </form>
                @endif
            </li>
        @endforeach
    </ul>
    <div class="cart-total">
        <span>Total</span>
        <b class="mono">{{ Formata::moeda((float) $ro->valor_total) }}</b>
    </div>
</section>
