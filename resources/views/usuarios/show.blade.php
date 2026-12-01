@php use App\Support\Formata; @endphp
<x-layout :title="$usuario->nome_exibicao">
    <div class="crumb"><a href="{{ route('usuarios.index') }}">Usuários</a></div>
    <div class="page-head">
        <div class="person" style="gap:16px">
            <x-avatar :usuario="$usuario" size="lg" />
            <div>
                <h1 style="font-size:22px;font-weight:600;letter-spacing:-.02em">{{ $usuario->nome_exibicao }}</h1>
                <p class="sub muted">{{ $usuario->funcao?->titulo }}{{ $usuario->empresa ? ' · '.$usuario->empresa->nome : '' }}</p>
            </div>
        </div>
        <div class="actions">
            @unless ($usuario->st_ativo)<x-status valor="inativo" />@endunless
            <a class="btn" href="{{ route('usuarios.edit', $usuario) }}"><x-icon name="pencil" /> Editar</a>
            @if ($usuario->st_ativo && $usuario->id !== auth()->id())
                <form method="POST" action="{{ route('usuarios.destroy', $usuario) }}" data-confirm="Desativar este usuário? Ele não conseguirá mais entrar no sistema.">@csrf @method('DELETE')<button class="btn btn-danger">Desativar</button></form>
            @endif
        </div>
    </div>

    <div class="split">
        <div class="stack">
            <section class="card">
                <div class="card-head"><h2>Reservas recentes</h2></div>
                @forelse ($reservas as $r)
                    @if ($loop->first)<table class="table"><tbody>@endif
                    <tr class="row-link" data-href="{{ route('reservas.show', $r) }}">
                        <td><a class="primary" href="{{ route('reservas.show', $r) }}">{{ $r->titulo }}</a><div class="sub">{{ $r->sala?->nome }}</div></td>
                        <td class="mono">{{ Formata::data($r->datas_max_data) }}</td>
                        <td class="right"><x-status :valor="$r->st_pagamento" /></td>
                    </tr>
                    @if ($loop->last)</tbody></table>@endif
                @empty
                    <x-empty icon="clipboard">Nenhuma reserva em nome desta pessoa.</x-empty>
                @endforelse
            </section>
            @if ($afastamentos->isNotEmpty())
            <section class="card">
                <div class="card-head"><h2>Afastamentos</h2><a class="link small" href="{{ route('afastamentos.index', ['usuario' => $usuario->id]) }}">Ver todos</a></div>
                <table class="table"><tbody>
                @foreach ($afastamentos as $a)
                    <tr class="row-link" data-href="{{ route('afastamentos.show', $a) }}">
                        <td>{{ $a->tipo?->categoria }}</td>
                        <td class="mono nowrap">{{ $a->data_inicio->format('d/m/Y') }}{{ $a->data_termino && ! $a->data_termino->equalTo($a->data_inicio) ? ' – '.$a->data_termino->format('d/m/Y') : '' }}</td>
                        <td class="right">{{ $a->duracao }}</td>
                    </tr>
                @endforeach
                </tbody></table>
            </section>
            @endif
        </div>
        <section class="card">
            <div class="card-head"><h2>Cadastro</h2></div>
            <div class="card-body">
                <dl class="dl" style="grid-template-columns:100px 1fr">
                    <dt>E-mail</dt><dd style="word-break:break-all">{{ $usuario->email }}</dd>
                    <dt>Telefone</dt><dd class="mono">{{ $usuario->telefone ?: '—' }}</dd>
                    <dt>Usuário</dt><dd class="mono">{{ $usuario->username ?: '—' }}</dd>
                    <dt>CPF</dt><dd class="mono">{{ $usuario->cpf }}</dd>
                    <dt>Nascimento</dt><dd class="mono">{{ Formata::data($usuario->data_nascimento) }}</dd>
                    <dt>Endereço</dt><dd>{{ collect([$usuario->logradouro, $usuario->numero, $usuario->bairro])->filter()->join(', ') ?: '—' }}<div class="small muted">{{ collect([$usuario->municipio, $usuario->estado])->filter()->join(' / ') }}</div></dd>
                    <dt>Atuação</dt><dd>{{ $usuario->area_atuacao ?: '—' }}</dd>
                    <dt>Reservas</dt><dd>{{ $usuario->st_reservas === 'SIM' ? 'Pode reservar' : 'Não reserva' }}</dd>
                </dl>
                @if ($usuario->st_socio || $usuario->st_palestrante)
                    <div class="chips" style="margin-top:12px">
                        @if ($usuario->st_socio)<span class="chip">Sócio</span>@endif
                        @if ($usuario->st_palestrante)<span class="chip">Palestrante</span>@endif
                    </div>
                @endif
                @if ($usuario->minibiografia)<div class="divider"></div><p class="text-block small">{{ $usuario->minibiografia }}</p>@endif
            </div>
        </section>
    </div>
</x-layout>
