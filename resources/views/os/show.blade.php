@php use App\Support\Formata; @endphp
<x-layout :title="'OS #'.$os->id">
    <x-page-head :title="$os->descricao_breve" :sub="'OS #'.$os->id.' · '.$os->setor?->setor" :crumbs="['Ordens de serviço' => route('ordens-servico.index')]">
        <x-slot:actions>
            <x-status :valor="$os->status" />
            <a class="btn" href="{{ route('ordens-servico.edit', $os) }}"><x-icon name="pencil" /> Editar</a>
            <form method="POST" action="{{ route('ordens-servico.destroy', $os) }}" data-confirm="Excluir esta OS?">@csrf @method('DELETE')<button class="btn btn-danger btn-icon" title="Excluir"><x-icon name="trash" /></button></form>
        </x-slot:actions>
    </x-page-head>
    <div class="split">
        <div class="stack">
            <section class="card">
                <div class="card-head"><h2>Pedido</h2></div>
                <div class="card-body text-block">{{ $os->descricao_detalhada }}</div>
            </section>
            <section class="card">
                <div class="card-head"><h2>Andamento</h2></div>
                @if ($os->andamentos->isNotEmpty())
                <ul class="log">
                    @foreach ($os->andamentos as $a)
                        <li>
                            <div style="display:flex;justify-content:space-between;gap:10px;align-items:center;margin-bottom:4px">
                                <span class="small"><b style="font-weight:500">{{ $a->responsavel?->nome_exibicao ?? $a->created_by }}</b> <span class="muted mono">{{ Formata::data($a->created, 'd/m/Y H:i') }}</span></span>
                                <x-status :valor="$a->status" />
                            </div>
                            <div class="text-block">{{ $a->texto }}</div>
                        </li>
                    @endforeach
                </ul>
                @endif
                <form method="POST" action="{{ route('ordens-servico.andamentos.store', $os) }}" class="card-foot form-grid">
                    @csrf
                    <x-textarea name="texto" label="Registrar andamento" rows="3" placeholder="O que foi feito, o que falta…" />
                    <x-select name="status" label="Novo status" :options="config('infoinova.os_status')" :value="$os->status === 'aguardando' ? 'em_andamento' : $os->status" col="col-4" />
                    <x-select name="responsavel_id" label="Responsável" :options="$os->setor?->responsaveis->mapWithKeys(fn ($u) => [$u->id => $u->nome_exibicao]) ?? []" :value="$os->responsavel_id" placeholder="Eu mesmo" col="col-4" />
                    <div class="col-4" style="display:flex;align-items:end;justify-content:flex-end"><button class="btn btn-primary">Registrar</button></div>
                </form>
            </section>
        </div>
        <section class="card">
            <div class="card-head"><h2>Detalhes</h2></div>
            <div class="card-body">
                <dl class="dl" style="grid-template-columns:100px 1fr">
                    <dt>Solicitante</dt><dd>{{ $os->solicitante?->nome_exibicao }}</dd>
                    <dt>Aberta em</dt><dd class="mono">{{ Formata::data($os->created, 'd/m/Y H:i') }}</dd>
                    <dt>Prazo</dt><dd class="mono">{{ Formata::data($os->data_entrega) }}</dd>
                    <dt>Responsável</dt><dd>{{ $os->responsavel?->nome_exibicao ?? 'Não atribuído' }}</dd>
                    <dt>Setor</dt><dd>{{ $os->setor?->setor }}</dd>
                </dl>
                @if ($os->descricao_final)<div class="divider"></div><div class="label">Conclusão</div><p class="text-block">{{ $os->descricao_final }}</p>@endif
            </div>
        </section>
    </div>
</x-layout>
