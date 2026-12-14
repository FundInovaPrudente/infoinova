{{-- Troca a opção de um espaço do pedido sem refazer a reserva. $item, $acao --}}
<details class="swap-option">
    <summary>Trocar opção</summary>
    <form method="POST" action="{{ $acao }}" class="swap-form" data-swap>
        @csrf @method('PATCH')
        <select name="opcao" class="select" data-swap-opcao>
            @foreach ($item->espaco->opcoes as $o)
                <option value="{{ $o['chave'] }}" data-cobranca="{{ $o['cobranca'] }}" @selected($item->opcao === $o['chave'])>{{ $o['nome'] }} · {{ \App\Models\Espaco::precoOpcao($o) }}</option>
            @endforeach
        </select>
        @php $minFotos = config('infoinova.reserva_online.min_fotos', 10); @endphp
        @if (! empty($equipe))
            <input type="number" name="qtd_fotos" min="{{ $minFotos }}" max="5000" value="{{ max($minFotos, (int) $item->qtd_fotos) }}" class="input" placeholder="Fotos" title="Quantidade de fotos (mínimo {{ $minFotos }})" data-swap-fotos style="width:90px">
        @else
            <span class="small muted" data-swap-fotos>{{ $minFotos }} fotos (mínimo)</span>
        @endif
        <button class="btn btn-sm btn-primary">Salvar</button>
    </form>
</details>
