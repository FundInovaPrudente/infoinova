<x-layout :title="$afastamento->exists ? 'Editar afastamento' : 'Registrar afastamento'">
    <x-page-head :title="$afastamento->exists ? 'Editar afastamento' : 'Registrar afastamento'" :crumbs="['Afastamentos' => route('afastamentos.index')]" />
    <form method="POST" enctype="multipart/form-data" action="{{ $afastamento->exists ? route('afastamentos.update', $afastamento) : route('afastamentos.store') }}" class="card" data-calc-dias>
        @csrf @if ($afastamento->exists) @method('PUT') @endif
        <div class="card-body form-grid">
            <x-autocomplete name="usuario_id" label="Colaborador" :url="route('busca', 'usuarios')" :value="$afastamento->usuario_id" :text="$afastamento->usuario?->nome_exibicao" col="col-6" required />
            <x-select name="tipo_afastamento_id" label="Tipo" :options="$tipos" :value="$afastamento->tipo_afastamento_id" placeholder="Escolha…" col="col-6" required />
            <x-input name="data_inicio" type="date" label="Início" :value="$afastamento->data_inicio?->toDateString()" col="col-3" required />
            <x-input name="data_termino" type="date" label="Término" :value="$afastamento->data_termino?->toDateString()" col="col-3" help="Vazio = mesmo dia" />
            <x-input name="dias" type="number" min="0" label="Dias" :value="$afastamento->dias" col="col-3" />
            <x-input name="horas" type="time" label="Ou horas" :value="$afastamento->horas ? substr($afastamento->horas, 0, 5) : null" col="col-3" help="Para afastamentos parciais" />
            <div class="field col-12 @error('arquivo') has-error @enderror">
                <label for="f_arquivo">Comprovante (atestado, declaração…) {{ $afastamento->arquivo ? '— já existe um arquivo; envie outro para substituir' : '' }}</label>
                <input type="file" id="f_arquivo" name="arquivo" class="input" style="padding-top:6px" accept=".pdf,.jpg,.jpeg,.png">
                @error('arquivo')<div class="error">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="card-foot form-actions">
            <a class="btn btn-ghost" href="{{ $afastamento->exists ? route('afastamentos.show', $afastamento) : route('afastamentos.index') }}">Cancelar</a>
            <button class="btn btn-primary">Salvar</button>
        </div>
    </form>
</x-layout>
