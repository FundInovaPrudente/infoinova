@php use App\Support\Formata; $max = $porSala->max('datas') ?: 1; @endphp
<x-layout title="Relatório de reservas">
    <x-page-head title="Reservas e ocupação" :sub="$de->format('d/m/Y').' a '.$ate->format('d/m/Y')" :crumbs="['Relatórios' => route('relatorios.index')]" />
    <div class="stats">
        <div class="stat"><div class="stat-label">Reservas</div><div class="stat-value">{{ $totais['reservas'] }}</div></div>
        <div class="stat"><div class="stat-label">Datas ocupadas</div><div class="stat-value">{{ $totais['datas'] }}</div></div>
        <div class="stat"><div class="stat-label">Confirmado</div><div class="stat-value" style="font-size:20px;padding-top:4px">{{ Formata::moeda($totais['confirmado']) }}</div></div>
        <div class="stat"><div class="stat-label">Pendente</div><div class="stat-value" style="font-size:20px;padding-top:4px">{{ Formata::moeda($totais['pendente']) }}</div></div>
        <div class="stat"><div class="stat-label">Isentas</div><div class="stat-value">{{ $totais['isentas'] }}</div></div>
    </div>
    <div class="card" style="margin-bottom:18px">
        <x-periodo :de="$de" :ate="$ate">
            <select name="sala" class="select"><option value="">Todas as salas</option>@foreach ($salas as $s)<option value="{{ $s->id }}" @selected(request('sala') == $s->id)>{{ $s->nome }}</option>@endforeach</select>
            <select name="pagamento" class="select"><option value="">Qualquer pagamento</option>@foreach (config('infoinova.pagamento_status') as $k => $v)<option value="{{ $k }}" @selected(request('pagamento') === $k)>{{ $v }}</option>@endforeach</select>
        </x-periodo>
        <div class="split" style="gap:0;align-items:stretch">
            <div class="table-wrap" style="border-right:1px solid var(--line)">
                <table class="table">
                    <thead><tr><th>Reserva</th><th>Sala</th><th class="right">Datas</th><th>Pagamento</th><th class="right">Total</th></tr></thead>
                    <tbody>
                    @forelse ($reservas as $r)
                        <tr class="row-link" data-href="{{ route('reservas.show', $r) }}">
                            <td style="max-width:320px"><span class="primary">{{ $r->titulo }}</span><div class="sub">{{ $r->responsavel }}</div></td>
                            <td>{{ $r->sala?->nome }}</td>
                            <td class="right mono">{{ $r->datas_periodo }}</td>
                            <td><x-status :valor="$r->st_pagamento" /></td>
                            <td class="right mono nowrap">{{ Formata::moeda($r->valor_total) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><x-empty icon="clipboard">Nenhuma reserva no período.</x-empty></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div>
                <div class="card-head"><h3>Datas por sala</h3></div>
                <div class="card-body stack" style="gap:12px">
                    @forelse ($porSala as $l)
                        <div>
                            <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:4px"><span>{{ $l->sala->nome }}</span><span class="mono">{{ $l->datas }}</span></div>
                            <div class="bar"><span style="width:{{ round($l->datas / $max * 100) }}%"></span></div>
                        </div>
                    @empty
                        <p class="muted small">Sem ocupação no período.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-layout>
