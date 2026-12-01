<x-layout title="Meu perfil">
    <x-page-head title="Meu perfil" :sub="$usuario->nome_exibicao.' · '.$usuario->funcao?->titulo" />
    <form method="POST" action="{{ route('perfil') }}" class="card" style="max-width:720px">
        @csrf @method('PUT')
        <div class="card-body form-grid">
            <x-input name="email" type="email" label="E-mail" :value="$usuario->email" col="col-6" required />
            <x-input name="telefone" label="Telefone" :value="$usuario->telefone" col="col-6" />
            <div class="section-title">Trocar senha</div>
            <x-input name="senha_atual" type="password" label="Senha atual" col="col-4" autocomplete="current-password" />
            <x-input name="senha" type="password" label="Nova senha" col="col-4" autocomplete="new-password" help="Mínimo de 8 caracteres" />
            <x-input name="senha_confirmation" type="password" label="Confirme a nova senha" col="col-4" autocomplete="new-password" />
        </div>
        <div class="card-foot form-actions"><button class="btn btn-primary">Salvar</button></div>
    </form>
</x-layout>
