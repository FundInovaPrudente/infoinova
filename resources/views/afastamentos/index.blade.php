<x-layout title="Afastamentos">
    <x-page-head title="Afastamentos" :sub="$pessoa ? 'Registros de '.$pessoa->nome_exibicao : 'Férias, atestados, abonos, licenças e folgas'">
        <x-slot:actions>@include('afastamentos._tabs')</x-slot:actions>
    </x-page-head>
    <div class="card">
        <form class="toolbar" method="GET" data-autosubmit>
            <input type="hidden" name="visao" value="registros">
            @if ($pessoa)<input type="hidden" name="usuario" value="{{ $pessoa->id }}"><a class="chip" href="{{ request()->fullUrlWithQuery(['usuario' => null]) }}">{{ $pessoa->primeiro_nome }} ✕</a>@endif
            <div class="search"><x-icon name="search" /><input class="input" name="q" value="{{ request('q') }}" placeholder="Nome do colaborador…"></div>
            <select name="tipo" class="select">
                <option value="">Todos os tipos</option>
                @foreach ($tipos as $id => $t)<option value="{{ $id }}" @selected(request('tipo') == $id)>{{ mb_convert_case(mb_strtolower($t), MB_CASE_TITLE) }}</option>@endforeach
            </select>
            <label class="small muted">De</label><input type="date" name="de" value="{{ request('de') }}" class="input">
            <label class="small muted">até</label><input type="date" name="ate" value="{{ request('ate') }}" class="input">
        </form>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Colaborador</th><th>Tipo</th><th>Período</th><th class="right">Duração</th><th></th></tr></thead>
                <tbody>
                @forelse ($afastamentos as $a)
                    <tr class="row-link" data-href="{{ route('afastamentos.show', $a) }}">
                        <td><div class="person"><x-avatar :usuario="$a->usuario" size="sm" /><a class="primary" href="{{ route('afastamentos.show', $a) }}">{{ $a->usuario?->nome_exibicao }}</a></div></td>
                        <td>{{ mb_convert_case(mb_strtolower($a->tipo?->categoria ?? ''), MB_CASE_TITLE) }}</td>
                        <td class="mono nowrap">{{ $a->data_inicio->format('d/m/Y') }}@if($a->data_termino && ! $a->data_termino->equalTo($a->data_inicio)) – {{ $a->data_termino->format('d/m/Y') }}@endif</td>
                        <td class="right nowrap">{{ $a->duracao }}</td>
                        <td class="right">@if($a->arquivo)<x-icon name="paperclip" width="15" class="muted" />@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-empty icon="user-off">Nenhum afastamento encontrado.</x-empty></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $afastamentos->links() }}
    </div>
</x-layout>
