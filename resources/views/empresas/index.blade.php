<x-layout title="Empresas">
    <x-page-head title="Empresas" sub="Residentes, parceiros e instituições">
        <x-slot:actions><a class="btn btn-primary" href="{{ route('empresas.create') }}"><x-icon name="plus" /> Nova empresa</a></x-slot:actions>
    </x-page-head>
    <div class="card">
        <form class="toolbar" method="GET">
            <div class="tabs">
                @foreach (['ativas' => 'Ativas', 'residentes' => 'Com modalidade', 'pendencias' => 'Com pendência', 'inativas' => 'Inativas', 'todas' => 'Todas'] as $k => $v)
                    <a href="{{ request()->fullUrlWithQuery(['filtro' => $k, 'page' => null]) }}" @class(['active' => $filtro === $k])>{{ $v }}</a>
                @endforeach
            </div>
            <input type="hidden" name="filtro" value="{{ $filtro }}">
            <div class="search"><x-icon name="search" /><input class="input" name="q" value="{{ request('q') }}" placeholder="Nome ou CNPJ…"></div>
        </form>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Empresa</th><th>CNPJ</th><th>Contato</th><th>Modalidade</th><th class="right">Pessoas</th><th></th></tr></thead>
                <tbody>
                @forelse ($empresas as $e)
                    <tr class="row-link" data-href="{{ route('empresas.show', $e) }}">
                        <td style="max-width:340px"><a class="primary" href="{{ route('empresas.show', $e) }}">{{ $e->nome }}</a>@if($e->razao_social && $e->razao_social !== $e->nome_fantasia)<div class="sub">{{ $e->razao_social }}</div>@endif</td>
                        <td class="mono nowrap">{{ $e->cnpj }}</td>
                        <td><div class="small">{{ $e->email }}</div><div class="sub mono">{{ $e->telefone }}</div></td>
                        <td><div class="chips">@foreach ($e->contratos as $c)<x-modalidade :modalidade="$c->modalidade" />@endforeach</div></td>
                        <td class="right mono">{{ $e->usuarios_count }}</td>
                        <td class="right nowrap">
                            @if ($e->st_pendencia)<span class="badge warn">Pendência</span>@endif
                            @unless ($e->st_ativo)<x-status valor="inativo" />@endunless
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty icon="building">Nenhuma empresa encontrada.</x-empty></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $empresas->links() }}
    </div>
</x-layout>
