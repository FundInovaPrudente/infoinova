@php use App\Support\Formata; @endphp
<x-layout title="Ordens de serviço">
    <x-page-head title="Ordens de serviço" sub="Pedidos para patrimônio, informática e zeladoria">
        <x-slot:actions><a class="btn btn-primary" href="{{ route('ordens-servico.create') }}"><x-icon name="plus" /> Abrir OS</a></x-slot:actions>
    </x-page-head>
    <div class="card">
        <form class="toolbar" method="GET" data-autosubmit>
            <div class="tabs">
                @foreach (['abertas' => 'Abertas', 'concluida' => 'Concluídas', 'cancelada' => 'Canceladas', 'todas' => 'Todas'] as $k => $v)
                    <a href="{{ request()->fullUrlWithQuery(['status' => $k, 'page' => null]) }}" @class(['active' => $status === $k])>{{ $v }}</a>
                @endforeach
            </div>
            <input type="hidden" name="status" value="{{ $status }}">
            <select name="setor" class="select">
                <option value="">Todos os setores</option>
                @foreach ($setores as $id => $s)<option value="{{ $id }}" @selected(request('setor') == $id)>{{ mb_convert_case(mb_strtolower($s), MB_CASE_TITLE) }}</option>@endforeach
            </select>
        </form>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>#</th><th>Pedido</th><th>Setor</th><th>Solicitante</th><th>Prazo</th><th>Status</th></tr></thead>
                <tbody>
                @forelse ($ordens as $o)
                    <tr class="row-link" data-href="{{ route('ordens-servico.show', $o) }}">
                        <td class="mono muted">{{ $o->id }}</td>
                        <td style="max-width:380px"><a class="primary" href="{{ route('ordens-servico.show', $o) }}">{{ $o->descricao_breve }}</a><div class="sub">{{ \Illuminate\Support\Str::limit($o->descricao_detalhada, 80) }}</div></td>
                        <td>{{ mb_convert_case(mb_strtolower($o->setor?->setor ?? ''), MB_CASE_TITLE) }}</td>
                        <td>{{ $o->solicitante?->nome_exibicao }}<div class="sub mono">{{ Formata::data($o->created) }}</div></td>
                        <td class="mono nowrap" @if($o->data_entrega && $o->data_entrega->isPast() && in_array($o->status, ['aguardando','em_andamento'])) style="color:var(--bad)" @endif>{{ Formata::data($o->data_entrega) }}</td>
                        <td><x-status :valor="$o->status" /></td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty icon="wrench">Nenhuma ordem de serviço.</x-empty></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $ordens->links() }}
    </div>
</x-layout>
