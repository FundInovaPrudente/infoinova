<x-layout :title="'Patrimônio · '.$sala->nome">
    <x-page-head :title="$sala->nome" :sub="trim(mb_convert_case(mb_strtolower($sala->localizacao ?? ''), MB_CASE_TITLE).' · '.$itens->sum('quantidade').' '.($itens->sum('quantidade') == 1 ? 'material' : 'materiais'), ' ·')" :crumbs="['Patrimônio' => route('patrimonio.index')]">
        <x-slot:actions>
            <form method="GET" class="day-nav" style="width:auto">
                <select class="select" style="height:34px;width:220px" onchange="if(this.value) location = '{{ url('patrimonio/salas') }}/' + this.value">
                    @foreach ($salas as $id => $n)<option value="{{ $id }}" @selected($id == $sala->id)>{{ $n }}</option>@endforeach
                </select>
            </form>
        </x-slot:actions>
    </x-page-head>

    <div class="split">
        <section class="card">
            <div class="card-head">
                <h2>Materiais</h2>
                <div class="tabs">
                    <a href="{{ route('patrimonio.sala', $sala) }}" @class(['active' => ! request('estado')])>Todos</a>
                    @foreach ($estados as $k => [$label])
                        @if ($resumo[$k] ?? 0)<a href="{{ route('patrimonio.sala', [$sala, 'estado' => $k]) }}" @class(['active' => request('estado') === $k])>{{ $label }} <span class="mono muted">{{ $resumo[$k] }}</span></a>@endif
                    @endforeach
                </div>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Material</th><th class="right">Qtd.</th><th>Estado</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($itens as $i)
                        <tr>
                            <td><span class="primary">{{ $i->titulo }}</span>@if($i->observacao)<div class="sub">{{ $i->observacao }}</div>@endif</td>
                            <td class="right mono">{{ $i->quantidade }}</td>
                            <td>
                                <form method="POST" action="{{ route('patrimonio.estado', $i) }}" class="estado-form">
                                    @csrf @method('PATCH')
                                    <select name="estado" class="select estado-select estado-{{ $i->estado }}" onchange="this.form.submit()" title="Mudar estado">
                                        @foreach ($estados as $k => [$label])<option value="{{ $k }}" @selected($i->estado === $k)>{{ $label }}</option>@endforeach
                                    </select>
                                </form>
                            </td>
                            <td class="right nowrap">
                                <a class="btn btn-ghost btn-sm btn-icon" href="{{ route('patrimonio.edit', $i) }}" title="Editar"><x-icon name="pencil" /></a>
                                <form method="POST" action="{{ route('patrimonio.destroy', $i) }}" style="display:inline" data-confirm="Remover “{{ $i->titulo }}” desta sala?">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm btn-icon" title="Remover"><x-icon name="trash" /></button></form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><x-empty icon="package">{{ request('estado') ? 'Nenhum material neste estado.' : 'Nenhum material cadastrado nesta sala ainda.' }}</x-empty></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card">
            <div class="card-head"><h2>Adicionar a esta sala</h2></div>
            <form method="POST" action="{{ route('patrimonio.store') }}" class="card-body form-grid">
                @csrf
                <input type="hidden" name="sala_id" value="{{ $sala->id }}">
                <input type="hidden" name="voltar" value="sala">
                <x-input name="titulo" label="Material" col="col-12" required placeholder="Ex.: Cadeira giratória" />
                <x-select name="estado" label="Estado" :options="collect($estados)->map(fn ($e) => $e[0])" value="bom" col="col-8" />
                <x-input name="quantidade" type="number" min="1" label="Qtd." value="1" col="col-4" />
                <x-input name="observacao" label="Observação" col="col-12" placeholder="Opcional" />
                <div class="col-12"><button class="btn btn-primary" style="width:100%"><x-icon name="plus" /> Adicionar</button></div>
            </form>
        </section>
    </div>
</x-layout>
