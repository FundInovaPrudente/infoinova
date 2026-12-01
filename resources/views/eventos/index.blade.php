<x-layout title="Eventos">
    <x-page-head title="Eventos" sub="Palestras, cursos, workshops e eventos sediados">
        <x-slot:actions>
            <a class="btn btn-primary" href="{{ route('eventos.create') }}"><x-icon name="plus" /> Novo evento</a>
        </x-slot:actions>
    </x-page-head>
    <div class="card">
        <form class="toolbar" method="GET" data-autosubmit>
            <div class="tabs">
                @foreach (['proximos' => 'Próximos', 'realizados' => 'Realizados', 'todos' => 'Todos'] as $k => $v)
                    <a href="{{ request()->fullUrlWithQuery(['quando' => $k, 'page' => null]) }}" @class(['active' => $quando === $k])>{{ $v }}</a>
                @endforeach
            </div>
            <input type="hidden" name="quando" value="{{ $quando }}">
            <div class="search"><x-icon name="search" /><input class="input" name="q" value="{{ request('q') }}" placeholder="Título ou ministrante…"></div>
            <select name="tipo" class="select">
                <option value="">Todos os tipos</option>
                @foreach ($tipos as $id => $nome)<option value="{{ $id }}" @selected(request('tipo') == $id)>{{ $nome }}</option>@endforeach
            </select>
        </form>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Evento</th><th>Quando</th><th>Tipo</th><th>Organização</th><th class="right">Público</th></tr></thead>
                <tbody>
                @forelse ($eventos as $e)
                    <tr class="row-link" data-href="{{ route('eventos.show', $e) }}">
                        <td style="max-width:380px"><a class="primary" href="{{ route('eventos.show', $e) }}">{{ $e->titulo }}</a>@if($e->ministrante)<div class="sub">{{ $e->ministrante }}</div>@endif</td>
                        <td class="nowrap mono">{{ $e->data_horario_inicio->format('d/m/y H:i') }}
                            @unless ($e->data_horario_inicio->isSameDay($e->data_horario_termino))<div class="sub">até {{ $e->data_horario_termino->format('d/m') }}</div>@endunless
                        </td>
                        <td>@if($e->tipo)<span class="chip">{{ $e->tipo->categoria }}</span>@endif</td>
                        <td style="max-width:260px">{{ $e->organizador }}</td>
                        <td class="right mono">{{ $e->qtd_participantes ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-empty icon="megaphone">Nenhum evento encontrado.</x-empty></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $eventos->links() }}
    </div>
</x-layout>
