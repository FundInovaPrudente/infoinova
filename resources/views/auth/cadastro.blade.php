<x-publico title="Criar conta">
    <div style="max-width:760px;margin:0 auto">
        <div class="page-head">
            <div>
                <h1>Criar conta para reservar</h1>
                <p class="sub">Leva um minuto. Depois é só escolher o espaço e pagar via Pix. Já tem conta? <a class="link" href="{{ route('login') }}">Entrar</a></p>
            </div>
        </div>
        <form method="POST" action="{{ route('cadastro') }}" class="card" data-tipo-cadastro>
            @csrf
            <div class="card-body form-grid">
                <div class="col-12 tipo-toggle">
                    <label><input type="radio" name="tipo" value="pf" @checked(old('tipo', 'pf') === 'pf')><span><b>Pessoa física</b><small>Reservo em meu nome</small></span></label>
                    <label><input type="radio" name="tipo" value="pj" @checked(old('tipo') === 'pj')><span><b>Empresa ou instituição</b><small>Reservo em nome de uma empresa</small></span></label>
                </div>

                <div class="col-12 form-grid" data-pj>
                    <div class="section-title">Empresa</div>
                    <x-input name="cnpj" label="CNPJ" col="col-4" placeholder="00.000.000/0000-00" />
                    <x-input name="razao_social" label="Razão social" col="col-8" />
                </div>

                <div class="section-title">Seus dados</div>
                <x-input name="nome" label="Nome completo" col="col-8" required autocomplete="name" />
                <x-input name="cpf" label="CPF" col="col-4" required placeholder="000.000.000-00" />
                <x-input name="email" type="email" label="E-mail (será seu login)" col="col-6" required autocomplete="email" />
                <x-input name="telefone" label="Telefone / WhatsApp" col="col-6" required placeholder="(18) 90000-0000" autocomplete="tel" />

                <div class="section-title">Endereço <span class="muted" style="font-weight:400">(opcional)</span></div>
                <x-input name="cep" label="CEP" col="col-3" data-cep />
                <x-input name="logradouro" label="Endereço" col="col-6" />
                <x-input name="numero" label="Número" col="col-3" />
                <x-input name="bairro" label="Bairro" col="col-5" />
                <x-input name="municipio" label="Município" col="col-5" />
                <x-input name="estado" label="UF" col="col-2" maxlength="2" />

                <div class="section-title">Senha</div>
                <x-input name="senha" type="password" label="Senha" col="col-6" required autocomplete="new-password" help="Mínimo de 8 caracteres" />
                <x-input name="senha_confirmation" type="password" label="Repita a senha" col="col-6" required autocomplete="new-password" />
            </div>
            <div class="card-foot form-actions">
                <a class="btn btn-ghost" href="{{ route('reservar.catalogo') }}">Voltar</a>
                <button class="btn btn-primary">Criar conta</button>
            </div>
        </form>
    </div>
</x-publico>
