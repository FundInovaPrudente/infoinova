<x-layout :title="$visita->exists ? 'Editar visita' : 'Nova visita'">
    <x-page-head :title="$visita->exists ? 'Editar visita' : 'Nova visita técnica'" :crumbs="['Visitas técnicas' => route('visitas.index')]" />
    <form method="POST" action="{{ $visita->exists ? route('visitas.update', $visita) : route('visitas.store') }}" class="stack">
        @csrf @if ($visita->exists) @method('PUT') @endif
        <section class="card">
            <div class="card-head"><h2>Visita</h2></div>
            <div class="card-body form-grid">
                <x-input name="titulo" label="Instituição / título" :value="$visita->titulo" col="col-8" required />
                <x-input name="qtd_participantes" type="number" min="0" label="Participantes" :value="$visita->qtd_participantes" col="col-4" />
                <x-autocomplete name="empresa_id" label="Empresa responsável" :url="route('busca', 'empresas')" :value="$visita->empresa_id" :text="$visita->empresa?->nome" col="col-4" />
                <x-autocomplete name="setor_id" label="Setor" :url="route('busca', 'setores')" :value="$visita->setor_id" :text="$visita->setor?->setor" depends="f_empresa_id" col="col-4" />
                <x-autocomplete name="usuario_id" label="Pessoa responsável" :url="route('busca', 'usuarios')" :value="$visita->usuario_id" :text="$visita->usuario?->nome_exibicao" col="col-4" />
                <x-textarea name="observacoes" label="Objetivo e observações" :value="$visita->observacoes" rows="4" />
            </div>
        </section>
        <section class="card">
            <div class="card-head"><h2>Datas</h2></div>
            <div class="card-body form-grid">@include('partials.datas', ['modo' => 'visita'])</div>
            <div class="card-foot form-actions">
                <a class="btn btn-ghost" href="{{ $visita->exists ? route('visitas.show', $visita) : route('visitas.index') }}">Cancelar</a>
                <button class="btn btn-primary">Salvar</button>
            </div>
        </section>
    </form>
</x-layout>
