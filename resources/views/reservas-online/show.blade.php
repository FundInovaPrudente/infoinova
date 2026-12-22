@php use App\Support\Formata; @endphp
<x-layout :title="'Reserva '.$ro->codigo">
    <x-page-head :title="$ro->tematica" :sub="$ro->codigo.' · '.$ro->espacos_nomes" :crumbs="['Reservas online' => route('reservas-online.index')]">
        <x-slot:actions>
            <span class="badge {{ $ro->status_cor }}">{{ $ro->status_label }}</span>
            @if ($ro->reserva_id && $ro->itens->count() <= 1)
                <a class="btn" href="{{ route('reservas.show', $ro->reserva_id) }}"><x-icon name="calendar" /> Ver na agenda (#{{ $ro->reserva_id }})</a>
            @endif
        </x-slot:actions>
    </x-page-head>

    <div class="split split-wide">
        <div class="stack">
            @if ($ro->ativa)
                <section class="card" style="border-color:#b9d1f0">
                    <div class="card-head"><h2>{{ $ro->comprovante ? 'Conferir pagamento' : 'Aguardando o cliente pagar' }}</h2>
                        @if ($ro->status === 'pre_reserva')<span class="hint">Vence em <span class="countdown" data-expira="{{ $ro->expira_em->toIso8601String() }}"></span></span>@endif
                    </div>
                    <div class="card-body stack" style="gap:14px">
                        <p>Confira no extrato da conta da Fundação se entrou um Pix de <b class="mono">{{ Formata::moeda((float) $ro->valor_total) }}</b>{{ $ro->comprovante ? ' e compare com o comprovante abaixo' : '' }}. Ao confirmar, a reserva vai direto para a agenda como paga.</p>
                        <div class="actions">
                            <form method="POST" action="{{ route('reservas-online.confirmar', $ro) }}" data-confirm="Confirmar o pagamento de {{ Formata::moeda((float) $ro->valor_total) }} e colocar a reserva na agenda?">
                                @csrf
                                <button class="btn btn-primary"><x-icon name="check" /> Confirmar pagamento</button>
                            </form>
                            @unless ($ro->comprovante)<span class="small muted">Dá para confirmar mesmo sem comprovante (ex.: pagou presencialmente).</span>@endunless
                        </div>
                        <details>
                            <summary class="small" style="cursor:pointer;color:var(--bad)">Cancelar esta reserva</summary>
                            <form method="POST" action="{{ route('reservas-online.cancelar', $ro) }}" style="display:flex;gap:8px;margin-top:10px">
                                @csrf
                                <input name="motivo" class="input" placeholder="Motivo (o cliente vê esta mensagem)" required>
                                <button class="btn btn-danger">Cancelar</button>
                            </form>
                        </details>
                    </div>
                </section>
            @endif

            @if ($ro->comprovante)
                <section class="card">
                    <div class="card-head"><h2>Comprovante</h2><a class="link small" href="{{ route('reservas-online.comprovante', $ro) }}" target="_blank">Abrir em nova aba</a></div>
                    <div class="card-body">
                        <div class="receipt">
                            @if ($ro->comprovante_eh_imagem)
                                <img src="{{ route('reservas-online.comprovante', $ro) }}" alt="Comprovante">
                            @else
                                <iframe src="{{ route('reservas-online.comprovante', $ro) }}" title="Comprovante"></iframe>
                            @endif
                        </div>
                        <p class="small muted" style="margin-top:8px">Enviado em {{ $ro->comprovante_em?->format('d/m/Y H:i') }}</p>
                    </div>
                </section>
            @endif

            <section class="card">
                <div class="card-head"><h2>Espaços do pedido</h2><span class="hint">{{ $ro->itens->count() }}</span></div>
                <table class="table">
                    <thead><tr><th>Espaço</th><th>Sala na agenda</th><th>Quantidade</th><th class="right">Valor</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($ro->itens as $item)
                        <tr>
                            <td>
                                <span class="primary">{{ $item->espaco?->nome }}</span>
                                @if ($ro->ativa && \App\Models\Sala::estaIndisponivel((int) $item->sala_id))<span class="badge bad">Sala desabilitada</span>@endif
                                @if ($item->opcao_info)<div><span class="option-tag">{{ $item->opcao_info['nome'] }}</span></div>@endif
                                @if ($ro->ativa && $item->espaco?->temOpcoes())
                                    @include('portal._trocar-opcao', ['acao' => route('reservas-online.itens.opcao', [$ro, $item]), 'equipe' => true])
                                @endif
                            </td>
                            <td>{{ $item->sala?->nome }}</td>
                            <td class="mono">{{ $item->unidades_texto }}</td>
                            <td class="right mono">{{ Formata::moeda((float) $item->valor_total) }}</td>
                            <td class="right">@if ($item->reserva_id)<a class="link small" href="{{ route('reservas.show', $item->reserva_id) }}">Reserva #{{ $item->reserva_id }}</a>@endif</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </section>

            <section class="card">
                <div class="card-head"><h2>Datas</h2><span class="hint">Valem para todos os espaços</span></div>
                <table class="table">
                    <thead><tr><th>Data</th><th>Horário</th><th>Período</th></tr></thead>
                    <tbody>
                    @foreach ($ro->datas as $d)
                        <tr><td class="mono">{{ $d->data->format('d/m/Y') }} <span class="muted">{{ $d->data->translatedFormat('D') }}</span></td><td class="mono">{{ $d->horario }}</td><td>{{ $d->periodo_label ?? '—' }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </section>
            @if ($ro->observacoes)
                <section class="card"><div class="card-head"><h2>Observações do cliente</h2></div><div class="card-body text-block">{{ $ro->observacoes }}</div></section>
            @endif
        </div>

        <div class="stack">
            <section class="card">
                <div class="card-head"><h2>Andamento</h2></div>
                <div class="card-body">@include('portal._status')</div>
            </section>
            <section class="card">
                <div class="card-head"><h2>Cliente</h2></div>
                <div class="card-body">
                    <div class="person" style="margin-bottom:12px"><x-avatar :usuario="$ro->usuario" /><div><a class="primary link" href="{{ route('usuarios.show', $ro->usuario_id) }}" style="color:var(--ink)">{{ $ro->usuario?->nome_exibicao }}</a><div class="small muted">{{ $ro->usuario?->funcao?->titulo }}</div></div></div>
                    <dl class="dl" style="grid-template-columns:100px 1fr">
                        @if ($ro->empresa)<dt>Empresa</dt><dd><a class="link" href="{{ route('empresas.show', $ro->empresa) }}">{{ $ro->empresa->nome }}</a></dd>@endif
                        <dt>E-mail</dt><dd style="word-break:break-all">{{ $ro->usuario?->email }}</dd>
                        <dt>No dia</dt><dd>{{ $ro->contato_nome }}<div class="small mono muted">{{ $ro->contato_telefone }}</div></dd>
                        <dt>Participantes</dt><dd class="mono">{{ $ro->qtd_participantes ?? '—' }}</dd>
                        <dt>Total</dt><dd class="mono"><b>{{ Formata::moeda((float) $ro->valor_total) }}</b></dd>
                        @if ($ro->confirmada_por)<dt>Confirmada por</dt><dd>{{ $ro->confirmada_por }}</dd>@endif
                        @if ($ro->cancelada_por)<dt>Cancelada por</dt><dd>{{ $ro->cancelada_por }}<div class="small muted">{{ $ro->motivo_cancelamento }}</div></dd>@endif
                    </dl>
                </div>
            </section>
        </div>
    </div>
</x-layout>
