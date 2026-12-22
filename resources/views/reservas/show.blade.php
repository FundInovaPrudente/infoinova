@php use App\Support\Formata; @endphp
<x-layout :title="$reserva->titulo">
    <x-page-head :title="$reserva->titulo" :sub="$reserva->sala?->nome" :crumbs="['Reservas' => route('reservas.index')]">
        <x-slot:actions>
            <x-status :valor="$reserva->st_pagamento" />
            <a class="btn" href="{{ route('reservas.edit', $reserva) }}"><x-icon name="pencil" /> Editar</a>
            <form method="POST" action="{{ route('reservas.destroy', $reserva) }}" data-confirm="Excluir esta reserva e todas as suas datas?">
                @csrf @method('DELETE')
                <button class="btn btn-danger btn-icon" title="Excluir"><x-icon name="trash" /></button>
            </form>
        </x-slot:actions>
    </x-page-head>

    @if ($reserva->sala && ! $reserva->sala->disponivel)
        <div class="aviso-sala" style="margin-bottom:16px"><x-icon name="alert" />
            <div><b>A sala {{ $reserva->sala->nome }} está desabilitada para reserva.</b>
                {{ $reserva->sala->aviso_indisponivel ? $reserva->sala->aviso_indisponivel.'.' : '' }}
                Confira se as datas desta reserva ainda podem acontecer nela ou troque a sala em <a href="{{ route('reservas.edit', $reserva) }}">Editar</a>.
            </div>
        </div>
    @endif

    <div class="split">
        <div class="stack">
            <section class="card">
                <div class="card-head"><h2>Datas</h2><span class="hint">{{ $reserva->datas->count() }} {{ $reserva->datas->count() == 1 ? 'data' : 'datas' }}</span></div>
                <table class="table">
                    <thead><tr><th>Data</th><th>Horário</th><th>Período</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($reserva->datas as $d)
                        <tr @if($d->cancelada) style="color:var(--ink-3)" @endif>
                            <td class="mono nowrap" @if($d->cancelada) style="text-decoration:line-through" @endif>{{ $d->data->format('d/m/Y') }} <span class="muted">{{ $d->data->translatedFormat('D') }}</span></td>
                            <td class="mono">{{ $d->horario }}</td>
                            <td>{{ $d->periodo_label ?? '—' }}</td>
                            <td class="right">
                                <form method="POST" action="{{ route('reservas.datas.cancelar', [$reserva, $d]) }}" style="display:inline-flex;gap:8px;align-items:center">
                                    @csrf @method('PATCH')
                                    @if ($d->cancelada)<x-status valor="cancelado" />@endif
                                    <button class="btn btn-sm btn-ghost">{{ $d->cancelada ? 'Reativar' : 'Cancelar data' }}</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </section>

            @if ($reserva->observacoes)
            <section class="card">
                <div class="card-head"><h2>Observações</h2></div>
                <div class="card-body text-block">{{ $reserva->observacoes }}</div>
            </section>
            @endif
        </div>

        <div class="stack">
            @if ($salasMesmoLocal->isNotEmpty())
                <section class="card">
                    <div class="card-head"><h2>Mudar modalidade</h2></div>
                    <div class="card-body stack" style="gap:8px">
                        <p class="small muted">Mesmo local, outra forma de uso. Troca sem perder datas, responsável e pagamento.</p>
                        @php
                            // nome amigável da opção (ex.: "Com fotógrafo da Inova") a partir dos espaços da reserva online
                            $nomesOpcao = \App\Models\Espaco::whereNotNull('opcoes')->get()->flatMap(fn ($e) => collect($e->opcoes))->pluck('nome', 'sala_id');
                        @endphp
                        @foreach ($salasMesmoLocal as $outra)
                            <form method="POST" action="{{ route('reservas.trocar-sala', $reserva) }}" data-confirm="Trocar esta reserva para {{ $outra->nome }}?">
                                @csrf <input type="hidden" name="sala_id" value="{{ $outra->id }}">
                                <button class="btn" style="width:100%;height:auto;padding:7px 12px;flex-direction:column;gap:0">Mudar para {{ $outra->nome }}@if(isset($nomesOpcao[$outra->id]))<small class="muted" style="font-weight:400">{{ $nomesOpcao[$outra->id] }}</small>@endif</button>
                            </form>
                        @endforeach
                    </div>
                </section>
            @endif

            <section class="card">
                <div class="card-head"><h2>Responsável</h2></div>
                <div class="card-body">
                    <dl class="dl" style="grid-template-columns:110px 1fr">
                        @if ($reserva->empresa)<dt>Empresa</dt><dd><a class="link" href="{{ route('empresas.show', $reserva->empresa) }}">{{ $reserva->empresa->nome }}</a></dd>@endif
                        @if ($reserva->setor)<dt>Setor</dt><dd>{{ $reserva->setor->setor }}</dd>@endif
                        @if ($reserva->usuario)<dt>Pessoa</dt><dd><a class="link" href="{{ route('usuarios.show', $reserva->usuario) }}">{{ $reserva->usuario->nome_exibicao }}</a></dd>@endif
                        <dt>Contato</dt><dd>{{ $reserva->contato_nome ?: '—' }}<div class="small muted">{{ $reserva->contato_telefone }}</div></dd>
                        @if ($reserva->evento)<dt>Evento</dt><dd><a class="link" href="{{ route('eventos.show', $reserva->evento) }}">{{ $reserva->evento->titulo }}</a></dd>@endif
                    </dl>
                </div>
            </section>

            <section class="card">
                <div class="card-head"><h2>Valores</h2></div>
                <div class="card-body">
                    <dl class="dl" style="grid-template-columns:110px 1fr">
                        <dt>Valor</dt><dd class="mono">{{ Formata::moeda($reserva->valor_reserva) }}</dd>
                        @if ($reserva->valor_extra)<dt>Extras</dt><dd class="mono">{{ Formata::moeda($reserva->valor_extra) }}</dd>@endif
                        @if ($reserva->valor_desconto)<dt>Desconto</dt><dd class="mono">− {{ Formata::moeda($reserva->valor_desconto) }}</dd>@endif
                        <dt>Total</dt><dd class="mono" style="font-weight:600">{{ Formata::moeda($reserva->valor_total) }}</dd>
                        <dt>Cedido</dt><dd>{{ $reserva->cedido === 'SIM' ? 'Sim' : 'Não' }}</dd>
                        <dt>Uso próprio</dt><dd>{{ $reserva->st_uso_proprio === 'SIM' ? 'Sim' : 'Não' }}</dd>
                        @if ($reserva->qtd_inscritos || $reserva->qtd_participantes)
                            <dt>Público</dt><dd>{{ $reserva->qtd_participantes ?? '—' }} participantes / {{ $reserva->qtd_inscritos ?? '—' }} inscritos</dd>
                        @endif
                    </dl>
                    @if ($reserva->anexo)
                        <div class="divider"></div>
                        @if ($reserva->anexo_url)
                            <a class="btn btn-sm" href="{{ $reserva->anexo_url }}" target="_blank"><x-icon name="paperclip" /> Ver anexo</a>
                        @else
                            <span class="small muted"><x-icon name="paperclip" width="14" /> {{ $reserva->anexo }} (arquivo do sistema antigo)</span>
                        @endif
                    @endif
                </div>
            </section>

            <p class="small muted">Criada por {{ $reserva->created_by ?: '—' }} em {{ Formata::data($reserva->created, 'd/m/Y H:i') }}@if($reserva->modified_by) · alterada por {{ $reserva->modified_by }} em {{ Formata::data($reserva->modified, 'd/m/Y H:i') }}@endif</p>
        </div>
    </div>
</x-layout>
