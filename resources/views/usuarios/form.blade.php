<x-layout :title="$usuario->exists ? 'Editar usuário' : 'Novo usuário'">
    <x-page-head :title="$usuario->exists ? $usuario->nome_exibicao : 'Novo usuário'" :crumbs="['Usuários' => route('usuarios.index')]" />
    <form method="POST" enctype="multipart/form-data" action="{{ $usuario->exists ? route('usuarios.update', $usuario) : route('usuarios.store') }}" class="stack">
        @csrf @if ($usuario->exists) @method('PUT') @endif
        <section class="card">
            <div class="card-head"><h2>Dados pessoais</h2></div>
            <div class="card-body form-grid">
                <x-input name="nome" label="Nome completo" :value="$usuario->nome" col="col-8" required />
                <x-input name="data_nascimento" type="date" label="Nascimento" :value="$usuario->data_nascimento?->toDateString()" col="col-4" />
                <x-input name="cpf" label="CPF" :value="$usuario->cpf" col="col-4" required placeholder="000.000.000-00" />
                <x-input name="rg" label="RG" :value="$usuario->rg" col="col-4" />
                <x-input name="telefone" label="Telefone" :value="$usuario->telefone" col="col-4" placeholder="(18) 90000-0000" />
                <x-input name="email" type="email" label="E-mail" :value="$usuario->email" col="col-6" required />
                <div class="field col-6"><label for="f_foto">Foto</label><input type="file" id="f_foto" name="foto" accept="image/*" class="input" style="padding-top:6px">@error('foto')<div class="error">{{ $message }}</div>@enderror</div>
                <x-input name="nome_responsavel" label="Responsável (menores de idade)" :value="$usuario->nome_responsavel" col="col-6" />
                <x-input name="telefone_responsavel" label="Telefone do responsável" :value="$usuario->telefone_responsavel" col="col-6" />
            </div>
        </section>
        <section class="card">
            <div class="card-head"><h2>Endereço</h2><span class="hint">O CEP preenche o restante automaticamente</span></div>
            <div class="card-body form-grid">
                <x-input name="cep" label="CEP" :value="$usuario->cep" col="col-3" data-cep />
                <x-input name="logradouro" label="Logradouro" :value="$usuario->logradouro" col="col-6" />
                <x-input name="numero" label="Número" :value="$usuario->numero" col="col-3" />
                <x-input name="complemento" label="Complemento" :value="$usuario->complemento" col="col-3" />
                <x-input name="bairro" label="Bairro" :value="$usuario->bairro" col="col-3" />
                <x-input name="municipio" label="Município" :value="$usuario->municipio" col="col-4" />
                <x-input name="estado" label="UF" :value="$usuario->estado" col="col-2" maxlength="2" />
            </div>
        </section>
        <section class="card">
            <div class="card-head"><h2>Perfil</h2></div>
            <div class="card-body form-grid">
                <x-autocomplete name="empresa_id" label="Empresa" :url="route('busca', 'empresas')" :value="$usuario->empresa_id" :text="$usuario->empresa?->nome" col="col-6" />
                <x-input name="area_atuacao" label="Área de atuação" :value="$usuario->area_atuacao" col="col-6" />
                <x-select name="area_interesse" label="Interesse principal" :options="$interesses" :value="$usuario->area_interesse" placeholder="—" col="col-6" />
                <div class="col-6"></div>
                <x-textarea name="minibiografia" label="Minibiografia" :value="$usuario->minibiografia" rows="3" />
                <div class="col-12 checks">
                    <label class="check"><input type="checkbox" name="st_socio" value="1" @checked(old('st_socio', $usuario->st_socio))> Sócio</label>
                    <label class="check"><input type="checkbox" name="st_palestrante" value="1" @checked(old('st_palestrante', $usuario->st_palestrante))> Palestrante</label>
                </div>
            </div>
        </section>
        <section class="card">
            <div class="card-head"><h2>Acesso ao sistema</h2></div>
            <div class="card-body form-grid">
                <x-input name="username" label="Usuário" :value="$usuario->username" col="col-4" help="Usado no login, junto com o e-mail." />
                <x-select name="funcao_id" label="Função" :options="$funcoes" :value="$usuario->funcao_id" col="col-4" />
                <x-select name="st_reservas" label="Pode fazer reservas" :options="['NÃO' => 'Não', 'SIM' => 'Sim']" :value="$usuario->st_reservas" col="col-4" />
                <x-input name="senha" type="password" :label="$usuario->exists ? 'Nova senha' : 'Senha'" col="col-4" autocomplete="new-password" :help="$usuario->exists ? 'Deixe em branco para manter a atual.' : null" />
                <x-input name="senha_confirmation" type="password" label="Confirme a senha" col="col-4" autocomplete="new-password" />
                <div class="col-4" style="padding-top:26px"><label class="check"><input type="checkbox" name="st_ativo" value="1" @checked(old('st_ativo', $usuario->st_ativo))> Cadastro ativo</label></div>
            </div>
            <div class="card-foot form-actions">
                <a class="btn btn-ghost" href="{{ $usuario->exists ? route('usuarios.show', $usuario) : route('usuarios.index') }}">Cancelar</a>
                <button class="btn btn-primary">Salvar</button>
            </div>
        </section>
    </form>
</x-layout>
