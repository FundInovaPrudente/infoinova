<x-layout title="Patrimônio">
    <x-page-head title="Patrimônio" sub="Materiais de cada sala e o estado de conservação">
        <x-slot:actions>
            <div class="tabs">
                <a href="{{ route('patrimonio.index') }}" @class(['active' => $visao === 'salas'])>Por sala</a>
                <a href="{{ route('patrimonio.index', ['visao' => 'materiais']) }}" @class(['active' => $visao === 'materiais'])>Todos os materiais</a>
            </div>
            <a class="btn btn-primary" href="{{ route('patrimonio.create') }}"><x-icon name="plus" /> Cadastrar material</a>
        </x-slot:actions>
    </x-page-head>

    <div class="stats">
        <div class="stat"><span class="stat-ic c-violet"><x-icon name="package" /></span><div><div class="stat-label">Materiais cadastrados</div><div class="stat-value">{{ (int) $totaisEstado->sum() }}</div></div></div>
        <div class="stat"><span class="stat-ic c-green"><x-icon name="check" /></span><div><div class="stat-label">Novos ou bons</div><div class="stat-value">{{ (int) ($totaisEstado['novo'] ?? 0) + (int) ($totaisEstado['bom'] ?? 0) }}</div></div></div>
        <div class="stat"><span class="stat-ic c-orange"><x-icon name="alert" /></span><div><div class="stat-label">Regulares</div><div class="stat-value">{{ (int) ($totaisEstado['regular'] ?? 0) }}</div></div></div>
        <a class="stat" href="{{ route('patrimonio.index', ['visao' => 'materiais', 'estado' => 'ruim']) }}"><span class="stat-ic c-red"><x-icon name="wrench" /></span><div><div class="stat-label">Ruins ou inservíveis</div><div class="stat-value">{{ (int) ($totaisEstado['ruim'] ?? 0) + (int) ($totaisEstado['inservivel'] ?? 0) }}</div></div></a>
    </div>

    @if ($visao === 'salas')
        <div class="rooms">
            @foreach ($salas as $l)
                <a href="{{ route('patrimonio.sala', $l->sala) }}" class="card room-card">
                    <div style="display:flex;justify-content:space-between;gap:8px;align-items:start">
                        <div style="min-width:0">
                            <h3>{{ $l->sala->nome }}</h3>
                            <div class="small muted">{{ mb_convert_case(mb_strtolower($l->sala->localizacao ?? ''), MB_CASE_TITLE) }}</div>
                        </div>
                        @if ($l->atencao)<span class="badge bad">{{ $l->atencao }} p/ ver</span>@endif
                    </div>
                    @if ($l->total)
                        <div class="room-facts">
                            <span><b>{{ $l->total }}</b> {{ $l->total == 1 ? 'material' : 'materiais' }}</span>
                            <span><b>{{ $l->itens }}</b> {{ $l->itens == 1 ? 'tipo' : 'tipos' }}</span>
                        </div>
                        <div class="estado-bar" title="Estado de conservação">
                            @foreach ($estados as $k => [$label, $cor])
                                @if ($l->por_estado[$k] ?? 0)<span class="eb-{{ $k }}" style="flex:{{ $l->por_estado[$k] }}" title="{{ $label }}: {{ $l->por_estado[$k] }}"></span>@endif
                            @endforeach
                        </div>
                    @else
                        <div class="small muted">Nenhum material cadastrado</div>
                    @endif
                </a>
            @endforeach
        </div>
        <div class="chips small" style="margin-top:14px;align-items:center">
            <span class="muted">Legenda:</span>
            @foreach ($estados as $k => [$label, $cor])<span class="chip"><span class="eb-dot eb-{{ $k }}"></span> {{ $label }}</span>@endforeach
        </div>
    @else
        <div class="card">
            <form class="toolbar" method="GET" data-autosubmit>
                <input type="hidden" name="visao" value="materiais">
                <div class="search"><x-icon name="search" /><input class="input" name="q" value="{{ request('q') }}" placeholder="Buscar material…"></div>
                <select name="sala" class="select"><option value="">Todas as salas</option>@foreach ($salasLista as $id => $n)<option value="{{ $id }}" @selected(request('sala') == $id)>{{ $n }}</option>@endforeach</select>
                <select name="estado" class="select"><option value="">Qualquer estado</option>@foreach ($estados as $k => [$label])<option value="{{ $k }}" @selected(request('estado') === $k)>{{ $label }}</option>@endforeach</select>
            </form>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Material</th><th>Sala</th><th class="right">Qtd.</th><th>Estado</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($itens as $i)
                        <tr>
                            <td><span class="primary">{{ $i->titulo }}</span>@if($i->observacao)<div class="sub">{{ $i->observacao }}</div>@endif</td>
                            <td><a class="link" href="{{ route('patrimonio.sala', $i->sala_id) }}">{{ $i->sala?->nome }}</a></td>
                            <td class="right mono">{{ $i->quantidade }}</td>
                            <td><x-estado :estado="$i->estado" /></td>
                            <td class="right"><a class="btn btn-ghost btn-sm btn-icon" href="{{ route('patrimonio.edit', $i) }}" title="Editar"><x-icon name="pencil" /></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><x-empty icon="package">Nenhum material encontrado.</x-empty></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $itens->links() }}
        </div>
    @endif
</x-layout>
