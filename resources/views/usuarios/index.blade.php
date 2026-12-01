<x-layout title="Usuários">
    <x-page-head title="Usuários" sub="Pessoas cadastradas: equipe, visitantes, empresas e parceiros">
        <x-slot:actions><a class="btn btn-primary" href="{{ route('usuarios.create') }}"><x-icon name="plus" /> Novo usuário</a></x-slot:actions>
    </x-page-head>
    <div class="card">
        <form class="toolbar" method="GET" data-autosubmit>
            <div class="tabs">
                @foreach (['ativos' => 'Ativos', 'equipe' => 'Equipe Inova', 'inativos' => 'Inativos', 'todos' => 'Todos'] as $k => $v)
                    <a href="{{ request()->fullUrlWithQuery(['status' => $k, 'page' => null]) }}" @class(['active' => $status === $k])>{{ $v }}</a>
                @endforeach
            </div>
            <input type="hidden" name="status" value="{{ $status }}">
            <div class="search"><x-icon name="search" /><input class="input" name="q" value="{{ request('q') }}" placeholder="Nome, e-mail, CPF ou usuário…"></div>
            <select name="funcao" class="select">
                <option value="">Todas as funções</option>
                @foreach ($funcoes as $id => $t)<option value="{{ $id }}" @selected(request('funcao') == $id)>{{ $t }}</option>@endforeach
            </select>
        </form>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Nome</th><th>Contato</th><th>Função</th><th>Empresa</th><th></th></tr></thead>
                <tbody>
                @forelse ($usuarios as $u)
                    <tr class="row-link" data-href="{{ route('usuarios.show', $u) }}">
                        <td>
                            <div class="person">
                                <x-avatar :usuario="$u" size="sm" />
                                <div class="person-text"><a class="primary" href="{{ route('usuarios.show', $u) }}">{{ $u->nome_exibicao }}</a>@if($u->username)<span class="sub mono">{{ '@'.$u->username }}</span>@endif</div>
                            </div>
                        </td>
                        <td><div>{{ $u->email }}</div><div class="sub mono">{{ $u->telefone }}</div></td>
                        <td>{{ $u->funcao?->titulo }}</td>
                        <td style="max-width:240px">{{ $u->empresa?->nome }}</td>
                        <td class="right">@unless($u->st_ativo)<x-status valor="inativo" />@endunless</td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-empty icon="users">Nenhum usuário encontrado.</x-empty></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $usuarios->links() }}
    </div>
</x-layout>
