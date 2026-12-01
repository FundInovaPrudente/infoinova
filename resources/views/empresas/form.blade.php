<x-layout :title="$empresa->exists ? 'Editar empresa' : 'Nova empresa'">
    <x-page-head :title="$empresa->exists ? $empresa->nome : 'Nova empresa'" :crumbs="['Empresas' => route('empresas.index')]" />
    <form method="POST" action="{{ $empresa->exists ? route('empresas.update', $empresa) : route('empresas.store') }}" class="card">
        @csrf @if ($empresa->exists) @method('PUT') @endif
        <div class="card-body form-grid">
            <div class="field col-4 @error('cnpj') has-error @enderror">
                <label for="f_cnpj">CNPJ</label>
                <div style="display:flex;gap:6px">
                    <input id="f_cnpj" name="cnpj" class="input" value="{{ old('cnpj', $empresa->cnpj) }}" placeholder="00.000.000/0000-00">
                    <button type="button" class="btn" data-cnpj-lookup title="Buscar dados na Receita">Buscar</button>
                </div>
                @error('cnpj')<div class="error">{{ $message }}</div>@enderror
            </div>
            <x-input name="razao_social" label="Razão social" :value="$empresa->razao_social" col="col-8" required />
            <x-input name="nome_fantasia" label="Nome fantasia" :value="$empresa->nome_fantasia" col="col-6" />
            <x-input name="atividade_principal" label="Atividade principal" :value="$empresa->atividade_principal" col="col-6" />
            <x-input name="email" type="email" label="E-mail" :value="$empresa->email" col="col-6" />
            <x-input name="telefone" label="Telefone" :value="$empresa->telefone" col="col-6" />
            <div class="section-title">Endereço</div>
            <x-input name="cep" label="CEP" :value="$empresa->cep" col="col-3" data-cep />
            <x-input name="logradouro" label="Logradouro" :value="$empresa->logradouro" col="col-6" />
            <x-input name="numero" label="Número" :value="$empresa->numero" col="col-3" />
            <x-input name="complemento" label="Complemento" :value="$empresa->complemento" col="col-3" />
            <x-input name="bairro" label="Bairro" :value="$empresa->bairro" col="col-3" />
            <x-input name="municipio" label="Município" :value="$empresa->municipio" col="col-4" />
            <x-input name="estado" label="UF" :value="$empresa->estado" col="col-2" />
            <div class="col-12 checks">
                <label class="check"><input type="checkbox" name="st_ativo" value="1" @checked(old('st_ativo', $empresa->st_ativo))> Empresa ativa</label>
                <label class="check"><input type="checkbox" name="st_pendencia" value="1" @checked(old('st_pendencia', $empresa->st_pendencia))> Tem pendência (financeira ou documental)</label>
            </div>
        </div>
        <div class="card-foot form-actions">
            <a class="btn btn-ghost" href="{{ $empresa->exists ? route('empresas.show', $empresa) : route('empresas.index') }}">Cancelar</a>
            <button class="btn btn-primary">Salvar</button>
        </div>
    </form>
</x-layout>
