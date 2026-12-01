@props(['title' => null])
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}Espaços InfoInova</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=ibm-plex-mono:400,500,600|ibm-plex-sans:400,450,500,600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <header class="public-top">
        <div class="public-top-in">
            <a href="{{ route('reservar.catalogo') }}" class="brand" style="padding:0">
                <img src="{{ asset('images/logo-icone.png') }}" alt="" class="brand-mark">
                <span class="brand-name">Info<span>Inova</span></span>
            </a>
            <span class="spacer"></span>
            <a class="top-link" href="{{ route('reservar.catalogo') }}">Espaços</a>
            <a class="top-link" href="{{ route('login') }}">Entrar</a>
            <a class="btn btn-primary btn-sm" href="{{ route('cadastro') }}">Criar conta</a>
        </div>
    </header>
    <main class="public-main">
        @if (session('ok'))<div class="flash ok"><x-icon name="check" /> {{ session('ok') }}</div>@endif
        @if (session('erro'))<div class="flash bad"><x-icon name="alert" /> {{ session('erro') }}</div>@endif
        {{ $slot }}
    </main>
</body>
</html>
