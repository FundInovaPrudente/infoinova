<x-layout :title="$vistoria->exists ? 'Editar vistoria' : 'Nova vistoria'">
    <x-page-head :title="$vistoria->exists ? 'Editar vistoria' : 'Nova vistoria'" :crumbs="['Vistorias' => route('vistorias.index')]" />
    <form method="POST" action="{{ $vistoria->exists ? route('vistorias.update', $vistoria) : route('vistorias.store') }}" class="card">
        @csrf @if ($vistoria->exists) @method('PUT') @endif
        <div class="card-body form-grid">
            <x-input name="data" type="date" label="Data" :value="$vistoria->data?->toDateString()" col="col-4" required />
            <x-input name="horario_inicio" type="time" label="Início do turno" :value="substr($vistoria->horario_inicio ?? '', 0, 5)" col="col-4" required />
            <x-input name="horario_termino" type="time" label="Fim do turno" :value="substr($vistoria->horario_termino ?? '', 0, 5)" col="col-4" required />
            <x-autocomplete name="usuario_id" label="Vistoriador" :url="route('busca', 'usuarios')" :value="$vistoria->usuario_id" :text="($vistoria->usuario ?? \App\Models\Usuario::find($vistoria->usuario_id))?->nome_exibicao" col="col-6" />
            <x-autocomplete name="usuario_anterior_id" label="Recebeu o turno de" :url="route('busca', 'usuarios')" :value="$vistoria->usuario_anterior_id" :text="($vistoria->anterior ?? \App\Models\Usuario::find($vistoria->usuario_anterior_id))?->nome_exibicao" col="col-6" />
            @foreach (\App\Models\Vistoria::AREAS as $campo => $label)
                <x-textarea :name="$campo" :label="$label" :value="$vistoria->$campo" col="col-6" rows="3" placeholder="Sem ocorrências" />
            @endforeach
            <x-textarea name="outras_observacoes" label="Outras observações" :value="$vistoria->outras_observacoes" rows="3" />
        </div>
        <div class="card-foot form-actions">
            <a class="btn btn-ghost" href="{{ $vistoria->exists ? route('vistorias.show', $vistoria) : route('vistorias.index') }}">Cancelar</a>
            <button class="btn btn-primary">Salvar</button>
        </div>
    </form>
</x-layout>
