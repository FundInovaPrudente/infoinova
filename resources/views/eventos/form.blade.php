<x-layout :title="$evento->exists ? 'Editar evento' : 'Novo evento'">
    <x-page-head :title="$evento->exists ? 'Editar evento' : 'Novo evento'" :crumbs="['Eventos' => route('eventos.index')]" />
    <form method="POST" enctype="multipart/form-data" action="{{ $evento->exists ? route('eventos.update', $evento) : route('eventos.store') }}" class="card">
        @csrf @if ($evento->exists) @method('PUT') @endif
        <div class="card-body form-grid">
            <x-input name="titulo" label="Título" :value="$evento->titulo" col="col-8" required />
            <x-select name="tipo_evento_id" label="Tipo" :options="$tipos" :value="$evento->tipo_evento_id" placeholder="—" col="col-4" />
            <x-input name="data_horario_inicio" type="datetime-local" label="Início" :value="$evento->data_horario_inicio?->format('Y-m-d\TH:i')" col="col-4" required />
            <x-input name="data_horario_termino" type="datetime-local" label="Término" :value="$evento->data_horario_termino?->format('Y-m-d\TH:i')" col="col-4" required />
            <x-input name="ministrante" label="Ministrante" :value="$evento->ministrante" col="col-4" />
            <x-autocomplete name="empresa_id" label="Empresa organizadora" :url="route('busca', 'empresas')" :value="$evento->empresa_id" :text="$evento->empresa?->nome" col="col-4" />
            <x-autocomplete name="setor_id" label="Setor" :url="route('busca', 'setores')" :value="$evento->setor_id" :text="$evento->setor?->setor" depends="f_empresa_id" col="col-4" />
            <x-autocomplete name="usuario_id" label="Pessoa responsável" :url="route('busca', 'usuarios')" :value="$evento->usuario_id" :text="$evento->usuario?->nome_exibicao" col="col-4" />
            <x-input name="qtd_inscritos" type="number" min="0" label="Inscritos" :value="$evento->qtd_inscritos" col="col-3" />
            <x-input name="qtd_participantes" type="number" min="0" label="Participantes" :value="$evento->qtd_participantes" col="col-3" />
            <div class="field col-6"><label for="f_imagem">Imagem de divulgação</label><input type="file" id="f_imagem" name="imagem" accept="image/*" class="input" style="padding-top:6px">@error('imagem')<div class="error">{{ $message }}</div>@enderror</div>
            <x-textarea name="resumo" label="Resumo" :value="$evento->resumo" rows="4" />
            <x-textarea name="observacoes" label="Observações internas" :value="$evento->observacoes" rows="3" />
            <div class="col-12"><label class="check"><input type="checkbox" name="st_ativo" value="1" @checked(old('st_ativo', $evento->st_ativo ?? true))> Evento ativo</label></div>
        </div>
        <div class="card-foot form-actions">
            <a class="btn btn-ghost" href="{{ $evento->exists ? route('eventos.show', $evento) : route('eventos.index') }}">Cancelar</a>
            <button class="btn btn-primary">Salvar</button>
        </div>
    </form>
</x-layout>
