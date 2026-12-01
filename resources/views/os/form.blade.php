<x-layout :title="$os->exists ? 'Editar OS' : 'Abrir OS'">
    <x-page-head :title="$os->exists ? 'Editar OS #'.$os->id : 'Abrir ordem de serviço'" :crumbs="['Ordens de serviço' => route('ordens-servico.index')]" />
    <form method="POST" action="{{ $os->exists ? route('ordens-servico.update', $os) : route('ordens-servico.store') }}" class="card">
        @csrf @if ($os->exists) @method('PUT') @endif
        <div class="card-body form-grid">
            <x-input name="descricao_breve" label="Resumo" :value="$os->descricao_breve" col="col-6" required maxlength="45" placeholder="Ex.: Lâmpada queimada sala 12" />
            <x-select name="os_setor_id" label="Setor responsável" :options="$setores" :value="$os->os_setor_id" placeholder="Escolha…" col="col-3" required />
            <x-input name="data_entrega" type="date" label="Prazo desejado" :value="$os->data_entrega?->toDateString()" col="col-3" />
            <x-textarea name="descricao_detalhada" label="Descrição" :value="$os->descricao_detalhada" rows="5" required placeholder="Onde é, o que aconteceu, desde quando…" />
        </div>
        <div class="card-foot form-actions">
            <a class="btn btn-ghost" href="{{ $os->exists ? route('ordens-servico.show', $os) : route('ordens-servico.index') }}">Cancelar</a>
            <button class="btn btn-primary">{{ $os->exists ? 'Salvar' : 'Abrir OS' }}</button>
        </div>
    </form>
</x-layout>
