@props(['title' => null])
@php
    $u = auth()->user();
    $pendentesOnline = $u->pode('reservas_online') ? \App\Models\ReservaOnline::whereIn('status', ['em_analise'])->count() : 0;
    $menu = [
        'Reservas de espaço' => [
            ['reservar', 'reservar.catalogo', 'Reservar espaço', 'door', ['reservar.catalogo', 'reservar.espaco'], 'green'],
            ['reservar', 'reservar.minhas', 'Minhas reservas', 'clipboard', ['reservar.minhas', 'reservar.show'], 'blue'],
            ['reservas_online', 'reservas-online.index', 'Reservas online', 'inbox', ['reservas-online.*'], 'orange'],
            ['minhas_impressoes', 'impressoes.minhas', 'Minhas impressões', 'printer', ['impressoes.minhas'], 'teal'],
        ],
        'Operação' => [
            ['inicio', 'inicio', 'Início', 'home', 'inicio', 'blue'],
            ['agenda', 'agenda', 'Agenda', 'calendar', 'agenda', 'teal'],
            ['reservas', 'reservas.index', 'Reservas', 'clipboard', 'reservas.*', 'green'],
            ['salas', 'salas.index', 'Salas', 'door', 'salas.*', 'orange'],
            ['eventos', 'eventos.index', 'Eventos', 'megaphone', 'eventos.*', 'pink'],
            ['visitas', 'visitas.index', 'Visitas técnicas', 'map', 'visitas.*', 'violet'],
            ['impressoes', 'impressoes.index', 'Impressões', 'printer', 'impressoes.*', 'teal'],
        ],
        'Cadastros' => [
            ['usuarios', 'usuarios.index', 'Usuários', 'users', 'usuarios.*', 'blue'],
            ['empresas', 'empresas.index', 'Empresas', 'building', 'empresas.*', 'orange'],
        ],
        'Equipe' => [
            ['afastamentos', 'afastamentos.index', 'Afastamentos', 'user-off', 'afastamentos.*', 'pink'],
            ['abonos', 'abonos', 'Abonos', 'badge-check', 'abonos', 'green'],
        ],
        'Manutenção' => [
            ['patrimonio', 'patrimonio.index', 'Patrimônio', 'package', 'patrimonio.*', 'violet'],
            ['vistorias', 'vistorias.index', 'Vistorias', 'shield', 'vistorias.*', 'teal'],
            ['os', 'ordens-servico.index', 'Ordens de serviço', 'wrench', 'ordens-servico.*', 'orange'],
        ],
        'Gestão' => [
            ['relatorios', 'relatorios.index', 'Relatórios', 'chart', 'relatorios.*', 'violet'],
            ['configuracoes', 'configuracoes.index', 'Configurações', 'settings', 'configuracoes.*', 'blue'],
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <title>{{ isset($title) ? $title.' · ' : '' }}InfoInova</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=ibm-plex-mono:400,500|ibm-plex-sans:400,450,500,600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="app">
    <aside class="sidebar">
        <a href="{{ $u->pode('inicio') ? route('inicio') : route('reservar.catalogo') }}" class="brand">
            <img src="{{ asset('images/logo-icone.png') }}" alt="" class="brand-mark">
            <span class="brand-name">Info<span>Inova</span></span>
        </a>

        <nav class="nav">
            @foreach ($menu as $grupo => $itens)
                @php $visiveis = array_filter($itens, fn ($i) => $u->pode($i[0])); @endphp
                @if ($visiveis)
                    <div class="nav-group">
                        <div class="nav-title">{{ $grupo }}</div>
                        @foreach ($visiveis as [$mod, $rota, $label, $icone, $padrao, $cor])
                            <a href="{{ route($rota) }}" @class(['active' => request()->routeIs(...(array) $padrao)])>
                                <span class="ic ic-{{ $cor }}"><x-icon :name="$icone" /></span> {{ $label }}
                                @if ($mod === 'reservas_online' && ($pendentesOnline ?? 0) > 0)<span class="nav-badge">{{ $pendentesOnline }}</span>@endif
                            </a>
                        @endforeach
                    </div>
                @endif
            @endforeach
        </nav>

        <div class="sidebar-foot">
            <div class="me">
                <x-avatar :usuario="$u" size="sm" />
                <a href="{{ route('perfil') }}" style="min-width:0">
                    <div class="me-name">{{ $u->primeiro_nome }}</div>
                    <div class="me-role">{{ $u->funcao?->titulo }}</div>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn btn-ghost btn-sm btn-icon" title="Sair"><x-icon name="logout" /></button>
                </form>
            </div>
        </div>
    </aside>

    <div class="main">
        <header class="topbar">
            <button class="btn btn-icon" data-menu-toggle aria-label="Menu"><x-icon name="menu" /></button>
            <a href="{{ $u->pode('inicio') ? route('inicio') : route('reservar.catalogo') }}" class="brand" style="padding:0;gap:8px">
                <img src="{{ asset('images/logo-icone.png') }}" alt="" class="brand-mark" style="width:28px;height:28px">
                <span class="brand-name">Info<span>Inova</span></span>
            </a>
        </header>
        <main class="content">
            @if (session('ok'))
                <div class="flash ok"><x-icon name="check" /> {{ session('ok') }}</div>
            @endif
            @if (session('erro'))
                <div class="flash bad"><x-icon name="alert" /> {{ session('erro') }}</div>
            @endif
            {{ $slot }}
        </main>
    </div>
</div>
</body>
</html>
