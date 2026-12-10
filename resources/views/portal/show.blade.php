@php use App\Support\Formata; @endphp
<x-layout :title="'Reserva '.$ro->codigo">
    <x-page-head :title="$ro->tematica" :sub="'Pedido '.$ro->codigo.' · '.$ro->espacos_nomes" :crumbs="['Minhas reservas' => route('reservar.minhas')]">
        <x-slot:actions>
            <span class="badge {{ $ro->status_cor }}">{{ $ro->status_label }}</span>
        </x-slot:actions>
    </x-page-head>

    <div class="split split-wide">
        <div class="stack">
            @include('portal._carrinho', ['podeEditar' => $ro->editavel && $ro->usuario_id === auth()->id()])

            @if ($sugestoes->isNotEmpty())
                @include('portal._sugestoes')
            @endif

            @if ($ro->status === 'pre_reserva')
                <section class="card">
                    <div class="card-head"><h2>Pague com Pix</h2><span class="hint">Guardamos o horário por mais <span class="countdown" data-expira="{{ $ro->expira_em->toIso8601String() }}"></span></span></div>
                    <div class="card-body pix-box">
                        <div class="stats" style="margin:0;grid-template-columns:1fr 1fr">
                            <div class="stat"><span class="stat-ic c-green"><x-icon name="check" /></span><div><div class="stat-label">Valor a pagar</div><div class="stat-value">{{ Formata::moeda((float) $ro->valor_total) }}</div></div></div>
                            <div class="stat"><span class="stat-ic c-orange"><x-icon name="clock" /></span><div><div class="stat-label">Pague até</div><div class="stat-value" style="font-size:18px;padding-top:4px">{{ $ro->expira_em->format('d/m H:i') }}</div></div></div>
                        </div>
                        <div>
                            <div class="label">Pix copia e cola (já vem com o valor)</div>
                            <div class="pix-code" id="pix-codigo">{{ $pix }}</div>
                            <button type="button" class="btn btn-primary" style="margin-top:8px" data-copy="pix-codigo"><x-icon name="clipboard" /> Copiar código Pix</button>
                        </div>
                        <div>
                            <div class="label">Ou use a chave Pix (CNPJ)</div>
                            <div class="pix-key">
                                <div><span class="mono" id="pix-chave">{{ config('infoinova.pix.chave') }}</span><div class="small muted">Fundação Inova Prudente (FUNDEPI)</div></div>
                                <button type="button" class="btn btn-sm" data-copy="pix-chave">Copiar</button>
                            </div>
                        </div>
                        <p class="small muted">No app do seu banco, escolha <b>Pix → Pix copia e cola</b> e cole o código, ou pague para a chave acima o valor exato. Depois envie o comprovante logo abaixo.</p>
                    </div>
                </section>
            @endif

            @if (in_array($ro->status, ['pre_reserva', 'em_analise']))
                <section class="card">
                    <div class="card-head"><h2>{{ $ro->comprovante ? 'Comprovante enviado' : 'Enviar comprovante' }}</h2>@if($ro->comprovante)<a class="link small" href="{{ route('reservar.comprovante.ver', $ro) }}" target="_blank">Ver arquivo</a>@endif</div>
                    <form method="POST" enctype="multipart/form-data" action="{{ route('reservar.comprovante', $ro) }}" class="card-body" style="display:flex;gap:10px;align-items:end;flex-wrap:wrap">
                        @csrf
                        <div class="field" style="flex:1;min-width:240px">
                            <label for="comprovante">{{ $ro->comprovante ? 'Enviou o arquivo errado? Mande outro' : 'Foto ou PDF do comprovante do Pix' }}</label>
                            <input type="file" id="comprovante" name="comprovante" accept=".pdf,.jpg,.jpeg,.png,.webp" class="input" style="padding-top:6px" required>
                            @error('comprovante')<div class="error">{{ $message }}</div>@enderror
                        </div>
                        <button class="btn btn-primary">Enviar comprovante</button>
                    </form>
                    @if ($ro->status === 'em_analise')
                        <div class="card-foot small" style="color:var(--info)">Recebemos seu comprovante. A equipe confere o pagamento e confirma a reserva, normalmente no mesmo dia útil.</div>
                    @endif
                </section>
            @endif

            @if ($ro->status === 'confirmada')
                <div class="flash ok" style="margin:0"><x-icon name="check" /> Tudo certo! Sua reserva está confirmada e já consta na agenda da Inova.</div>
            @endif

            <section class="card">
                <div class="card-head"><h2>Datas e horários</h2><span class="hint">Valem para todos os espaços do pedido</span></div>
                <table class="table">
                    <thead><tr><th>Data</th><th>Horário</th><th>Período</th></tr></thead>
                    <tbody>
                    @foreach ($ro->datas as $d)
                        <tr>
                            <td class="mono nowrap">{{ $d->data->format('d/m/Y') }} <span class="muted">{{ $d->data->translatedFormat('D') }}</span></td>
                            <td class="mono">{{ $d->horario }}</td>
                            <td>{{ $d->periodo_label ?? '—' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </section>
        </div>

        <div class="stack">
            <section class="card">
                <div class="card-head"><h2>Andamento</h2></div>
                <div class="card-body">@include('portal._status')</div>
            </section>
            <section class="card">
                <div class="card-head"><h2>Resumo</h2></div>
                <div class="card-body">
                    <div class="summary-line"><span>Espaços</span><span class="mono">{{ $ro->itens->count() }}</span></div>
                    <div class="summary-line"><span>Total</span><b class="mono" style="color:var(--ink)">{{ Formata::moeda((float) $ro->valor_total) }}</b></div>
                    <div class="summary-line"><span>Responsável</span><span>{{ $ro->contato_nome }}</span></div>
                    <div class="summary-line"><span>Telefone</span><span class="mono">{{ $ro->contato_telefone }}</span></div>
                    @if ($ro->qtd_participantes)<div class="summary-line"><span>Participantes</span><span class="mono">{{ $ro->qtd_participantes }}</span></div>@endif
                    @if ($ro->ativa)
                        <div class="divider"></div>
                        <form method="POST" action="{{ route('reservar.cancelar', $ro) }}" data-confirm="Cancelar esta reserva? O horário será liberado para outras pessoas.">
                            @csrf
                            <button class="btn btn-danger btn-sm" style="width:100%">Cancelar reserva</button>
                        </form>
                    @endif
                </div>
            </section>
            <p class="small muted">Dúvidas? (18) 3909-9110 · contato@inovaprudente.com.br</p>
        </div>
    </div>
</x-layout>
