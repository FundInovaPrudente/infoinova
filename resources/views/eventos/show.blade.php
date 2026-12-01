@php use App\Support\Formata; @endphp
<x-layout :title="$evento->titulo">
    <x-page-head :title="$evento->titulo" :sub="$evento->tipo?->categoria" :crumbs="['Eventos' => route('eventos.index')]">
        <x-slot:actions>
            <a class="btn" href="{{ route('reservas.create') }}"><x-icon name="plus" /> Reservar sala</a>
            <a class="btn" href="{{ route('eventos.edit', $evento) }}"><x-icon name="pencil" /> Editar</a>
            <form method="POST" action="{{ route('eventos.destroy', $evento) }}" data-confirm="Excluir este evento?">@csrf @method('DELETE')<button class="btn btn-danger btn-icon" title="Excluir"><x-icon name="trash" /></button></form>
        </x-slot:actions>
    </x-page-head>
    <div class="split">
        <div class="stack">
            @if ($evento->resumo || $evento->observacoes)
            <section class="card">
                <div class="card-head"><h2>Sobre</h2></div>
                <div class="card-body stack">
                    @if ($evento->resumo)<p class="text-block">{{ $evento->resumo }}</p>@endif
                    @if ($evento->observacoes)<div><div class="label">Observações internas</div><p class="text-block">{{ $evento->observacoes }}</p></div>@endif
                </div>
            </section>
            @endif
            <section class="card">
                <div class="card-head"><h2>Reservas de sala</h2></div>
                @forelse ($evento->reservas as $r)
                    @if ($loop->first)<table class="table"><tbody>@endif
                    <tr class="row-link" data-href="{{ route('reservas.show', $r) }}">
                        <td><a class="primary" href="{{ route('reservas.show', $r) }}">{{ $r->sala?->nome }}</a><div class="sub">{{ $r->datas->map(fn ($d) => $d->data->format('d/m'))->join(', ') }}</div></td>
                        <td class="right"><x-status :valor="$r->st_pagamento" /></td>
                    </tr>
                    @if ($loop->last)</tbody></table>@endif
                @empty
                    <x-empty icon="clipboard">Nenhuma reserva vinculada a este evento.</x-empty>
                @endforelse
            </section>
        </div>
        <section class="card">
            @if ($evento->imagem_url)<img src="{{ $evento->imagem_url }}" alt="" style="border-radius:var(--radius) var(--radius) 0 0;width:100%;aspect-ratio:16/9;object-fit:cover" onerror="this.remove()">@endif
            <div class="card-body">
                <dl class="dl" style="grid-template-columns:110px 1fr">
                    <dt>Início</dt><dd class="mono">{{ $evento->data_horario_inicio->format('d/m/Y H:i') }}</dd>
                    <dt>Término</dt><dd class="mono">{{ $evento->data_horario_termino->format('d/m/Y H:i') }}</dd>
                    <dt>Ministrante</dt><dd>{{ $evento->ministrante ?: '—' }}</dd>
                    <dt>Organização</dt><dd>{{ $evento->organizador ?: '—' }}</dd>
                    <dt>Inscritos</dt><dd class="mono">{{ $evento->qtd_inscritos ?? '—' }}</dd>
                    <dt>Participantes</dt><dd class="mono">{{ $evento->qtd_participantes ?? '—' }}</dd>
                    <dt>Situação</dt><dd><x-status :valor="$evento->st_ativo === false ? 'inativo' : 'ativo'" /></dd>
                </dl>
            </div>
        </section>
    </div>
</x-layout>
