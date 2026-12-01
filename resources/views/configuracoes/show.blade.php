<x-layout :title="$titulo">
    <x-page-head :title="$titulo" :sub="$descricao" :crumbs="['Configurações' => route('configuracoes.index')]" />
    <section class="card" style="max-width:860px">
        <form method="POST" action="{{ route('configuracoes.store', $cadastro) }}" class="toolbar">
            @csrf
            <input name="valor" class="input" style="flex:1" placeholder="Novo item…" required>
            <button class="btn btn-primary"><x-icon name="plus" /> Adicionar</button>
            @error('valor')<div class="error small" style="width:100%">{{ $message }}</div>@enderror
        </form>
        <table class="table">
            <tbody>
            @foreach ($itens as $i)
                <tr>
                    <td>
                        <form method="POST" action="{{ route('configuracoes.update', [$cadastro, $i->id]) }}" style="display:flex;gap:6px">
                            @csrf @method('PUT')
                            <input name="valor" class="input" value="{{ $i->$campo }}" style="height:32px">
                            <button class="btn btn-sm" title="Salvar nome">Salvar</button>
                        </form>
                        @if ($cadastro === 'setores-os')
                            <div class="chips" style="margin-top:8px;align-items:center">
                                <span class="small muted">Responsáveis:</span>
                                @foreach ($i->responsaveis as $r)
                                    <form method="POST" action="{{ route('configuracoes.destroy', [$cadastro, $i->id]) }}" style="display:inline">
                                        @csrf @method('DELETE')<input type="hidden" name="usuario_id" value="{{ $r->id }}">
                                        <button class="chip" title="Remover">{{ $r->nome_exibicao }} ✕</button>
                                    </form>
                                @endforeach
                            </div>
                            <form method="POST" action="{{ route('configuracoes.store', $cadastro) }}" class="form-grid" style="margin-top:8px">
                                @csrf <input type="hidden" name="setor_id" value="{{ $i->id }}">
                                <x-autocomplete :name="'usuario_id'" :url="route('busca', 'usuarios')" col="col-8" placeholder="Adicionar responsável…" />
                                <div class="col-4"><button class="btn btn-sm">Adicionar</button></div>
                            </form>
                        @endif
                    </td>
                    <td class="right nowrap" style="width:160px">
                        @if (! is_null($i->uso))<span class="small muted">{{ $i->uso }} em uso</span>@endif
                        @if (! $i->uso)
                            <form method="POST" action="{{ route('configuracoes.destroy', [$cadastro, $i->id]) }}" style="display:inline" data-confirm="Excluir este item?">
                                @csrf @method('DELETE')<button class="btn btn-ghost btn-sm btn-icon" title="Excluir"><x-icon name="trash" /></button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </section>
</x-layout>
