<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <title>Entrar · InfoInova</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=ibm-plex-mono:400,500|ibm-plex-sans:400,450,500,600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="login">
    <div class="login-side">
        <div class="brand" style="padding:0">
            <img src="{{ asset('images/logo-icone.png') }}" alt="" class="brand-mark">
            <span class="brand-name">Info<span>Inova</span></span>
        </div>
        <blockquote>Salas, eventos e equipe da Inova Prudente <span>em um só lugar.</span></blockquote>
        <div class="muted small">Fundação Inova Prudente</div>
    </div>
    <div class="login-main">
        <form method="POST" action="{{ url('/login') }}" class="login-box stack">
            @csrf
            <div>
                <h1>Entrar</h1>
                <p class="muted" style="margin-top:4px">Use seu usuário ou e-mail cadastrado.</p>
            </div>
            <div class="field @error('login') has-error @enderror">
                <label for="login">Usuário ou e-mail</label>
                <input id="login" name="login" class="input" value="{{ old('login') }}" autofocus autocomplete="username" required>
                @error('login')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="senha">Senha</label>
                <input id="senha" name="senha" type="password" class="input" autocomplete="current-password" required>
            </div>
            <button class="btn btn-primary" style="height:38px">Entrar</button>
            <div class="divider" style="margin:4px 0"></div>
            <p class="small muted" style="text-align:center">Quer reservar uma sala da Inova? <a class="link" href="{{ route('cadastro') }}">Crie sua conta</a> ou <a class="link" href="{{ route('reservar.catalogo') }}">veja os espaços</a>.</p>
        </form>
    </div>
</div>
</body>
</html>
