@php
    use App\Support\Formata;
    $fotos = $espaco->fotos_url;
    $cfg = config('infoinova.reserva_online');
    $horas = [];
    for ($t = strtotime($cfg['abre']); $t <= strtotime($cfg['fecha']); $t += 1800) { $horas[] = date('H:i', $t); }
    $linhas = old('datas', [['data' => '', 'periodo' => '', 'horario_inicio' => '', 'horario_termino' => '']]);
@endphp
<x-dynamic-component :component="auth()->check() ? 'layout' : 'publico'" :title="$espaco->nome">
    <div class="crumb"><a href="{{ route('reservar.catalogo') }}">Espaços</a></div>
    <div class="page-head">
        <div>
            <h1>{{ $espaco->nome }}</h1>
            <p class="sub">{{ $espaco->capacidade }}{{ $espaco->capacidade ? ' · ' : '' }}<span class="price" style="font-size:14px">{{ $espaco->preco }}</span></p>
        </div>
    </div>

            @if ($pedidoAberto && $espaco->podeReservar())
                @php $jaTem = $pedidoAberto->itens->contains('espaco_id', $espaco->id); @endphp
                <section class="card open-order" style="margin-bottom:18px">
                    <div class="card-body" style="display:flex;gap:14px;align-items:center;justify-content:space-between;flex-wrap:wrap">
                        <div style="min-width:0;flex:1 1 320px">
                            <div class="kind">Pedido em aberto · {{ $pedidoAberto->codigo }}</div>
                            <b>{{ $pedidoAberto->tematica }}</b>
                            <div class="small muted">{{ $pedidoAberto->espacos_nomes }} · {{ $pedidoAberto->datas->map(fn ($d) => $d->data->format('d/m'))->join(', ') }}</div>
                        </div>
                        <form method="POST" action="{{ route('reservar.itens.store', $pedidoAberto) }}">
                            @csrf <input type="hidden" name="espaco" value="{{ $espaco->slug }}">
                            <button class="btn btn-primary"><x-icon name="plus" /> {{ $jaTem ? 'Adicionar mais uma sala ao pedido' : 'Adicionar ao meu pedido' }}</button>
                        </form>
                    </div>
                    <div class="card-foot small muted">Usa as mesmas datas, horários e dados do pedido. Se for um evento diferente, preencha o formulário abaixo para fazer uma reserva separada.</div>
                </section>
            @endif
    <div class="split split-wide">
        <div class="stack">
            @if ($fotos)
                <div @class(['gallery', 'one' => count($fotos) === 1])>
                    <img src="{{ $fotos[0] }}" alt="{{ $espaco->nome }}">
                    @if (count($fotos) > 1)
                        <div class="side">@foreach (array_slice($fotos, 1, 2) as $f)<img src="{{ $f }}" alt="">@endforeach</div>
                    @endif
                </div>
            @endif
            <p style="font-size:15px;color:var(--ink-2)">{{ $espaco->descricao }} Todas as salas contam com equipamentos multimídia e ambiente climatizado.</p>
            @if ($espaco->observacao_preco)<div class="flash" style="background:var(--warn-bg);color:var(--warn);margin:0"><x-icon name="alert" /> {{ $espaco->observacao_preco }}</div>@endif

            @if (! $espaco->podeReservar())
                <div class="card card-body">@if ($espaco->indisponivel)<b>Este espaço está indisponível para reserva no momento.</b>@if ($espaco->aviso_indisponivel) <span>{{ $espaco->aviso_indisponivel }}.</span>@endif<br>@else<b>{{ $espaco->motivo_sem_reserva ?: 'Este espaço não está disponível para reserva online.' }}</b>@endif <span class="muted">Fale com a equipe da Inova: (18) 3909-9110 · contato@inovaprudente.com.br</span></div>
            @elseif (! $usuario)
                <div class="card card-body" style="display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap">
                    <div><b>Para reservar, entre na sua conta.</b><div class="muted small">É rápido: se ainda não tem cadastro, crie em um minuto.</div></div>
                    <div class="actions"><a class="btn" href="{{ route('login') }}">Entrar</a><a class="btn btn-primary" href="{{ route('cadastro') }}">Criar conta</a></div>
                </div>
            @else
            <form method="POST" action="{{ route('reservar.store', $espaco) }}" id="form-reserva" class="stack"
                  data-reserva-form data-cobranca="{{ $espaco->cobranca }}" data-valor="{{ (float) $espaco->valor }}"
                  data-disponibilidade="{{ route('reservar.disponibilidade', $espaco) }}">
                @csrf
                @if ($espaco->temOpcoes())
                    @php $opAtual = old('opcao', $espaco->opcoes[0]['chave']); @endphp
                    <section class="card">
                        <div class="card-head"><h2>Como vai ser o uso?</h2><span class="hint">Escolha uma opção</span></div>
                        <div class="card-body">
                            <div class="option-cards">
                                @foreach ($espaco->opcoes as $o)
                                    <label class="option-card">
                                        <input type="radio" name="opcao" value="{{ $o['chave'] }}" data-opcao data-valor="{{ $o['valor'] }}" data-cobranca="{{ $o['cobranca'] }}" @checked($opAtual === $o['chave'])>
                                        <span>
                                            <b>{{ $o['nome'] }}</b>
                                            <small>{{ $o['descricao'] }}</small>
                                            <em>{{ \App\Models\Espaco::precoOpcao($o) }}</em>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            <div class="field" data-fotos style="margin-top:12px;max-width:260px" @if(collect($espaco->opcoes)->firstWhere('chave', $opAtual)['cobranca'] !== 'foto') hidden @endif>
                                <label for="f_qtd_fotos">Quantidade de fotos</label>
                                <input type="number" id="f_qtd_fotos" name="qtd_fotos" value="10" readonly tabindex="-1" class="input" style="pointer-events: none;">
                                <div class="help">O valor final segue o número de fotos entregues que deve ser acertado com a recepção. <br>O mínimo de fotos é 10.</div>
                                @error('qtd_fotos')<div class="error">{{ $message }}</div>@enderror
                            </div>
                            @error('opcao')<div class="error small" style="color:var(--bad)">{{ $message }}</div>@enderror
                        </div>
                    </section>
                @endif

                <section class="card">
                    <div class="card-head"><h2>1. Datas e horários</h2><span class="hint">{{ $espaco->cobranca === 'hora' ? 'Cobrança por hora · das '.$cfg['abre'].' às '.$cfg['fecha'] : 'Cobrança por período' }}</span></div>
                    <div class="card-body">
                        <div class="res-rows">
                            @foreach ($linhas as $k => $l)
                                @include('portal._linha', ['k' => $k, 'l' => $l])
                            @endforeach
                        </div>
                        @foreach ($errors->get('datas*') as $msgs)@foreach ($msgs as $m)<div class="error small" style="color:var(--bad);margin-top:8px">{{ $m }}</div>@endforeach @endforeach
                        <div class="actions" style="margin-top:12px">
                            <button type="button" class="btn btn-sm" data-add-row><x-icon name="plus" /> Adicionar outra data</button>
                            <button type="button" class="btn btn-sm" data-range-open><x-icon name="calendar" /> Vários dias seguidos</button>
                        </div>
                        @include('partials._intervalo', ['minData' => today()->toDateString()])
                        <template>@include('portal._linha', ['k' => '__i__', 'l' => []])</template>
                    </div>
                </section>

                <section class="card">
                    <div class="card-head"><h2>2. Sobre o uso</h2></div>
                    <div class="card-body form-grid">
                        <x-input name="tematica" label="Nome ou tema do evento" col="col-8" required placeholder="Ex.: Workshop de vendas" />
                        <x-input name="qtd_participantes" type="number" min="1" label="Participantes (aprox.)" col="col-4" />
                        <x-input name="contato_nome" label="Responsável no dia" :value="$usuario->nome_exibicao" col="col-6" required />
                        <x-input name="contato_telefone" label="Telefone / WhatsApp" :value="$usuario->telefone" col="col-6" required />
                        <x-textarea name="observacoes" label="Observações (opcional)" rows="3" placeholder="Precisa de algo específico? Conte para a equipe." />
                        <div class="col-12 field @error('termo') has-error @enderror">
                            <label class="check" style="align-items:start;font-size:13px;color:var(--ink-2)">
                                <input type="checkbox" name="termo" value="1" @checked(old('termo')) style="margin-top:2px">
                                Declaro a veracidade dos dados fornecidos. Declaro também estar ciente de que, na condição de locador, assumo a responsabilidade pela conservação do espaço, incluindo todo o mobiliário, equipamentos e acessórios que se localizam no ambiente que utilizarei.
                            </label>
                            @error('termo')<div class="error">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </section>
            </form>
            @endif
        </div>

        <aside class="summary">
            <section class="card">
                <div class="card-head"><h2>Resumo</h2></div>
                <div class="card-body">
                    <div class="summary-line"><span>Espaço</span><b style="color:var(--ink)">{{ $espaco->nome }}</b></div>
                    <div class="summary-line"><span>Valor</span><span class="mono" style="text-align:right">{!! $espaco->temOpcoes() ? collect($espaco->opcoes)->map(fn ($o) => e(\App\Models\Espaco::precoOpcao($o)))->join('<br>') : e($espaco->preco) !!}</span></div>
                    @if ($espaco->podeReservar() && $usuario)
                        <div class="summary-line"><span data-unidades-label>{{ $espaco->cobranca === 'hora' ? 'Horas' : 'Períodos' }}</span><span class="mono" data-total-unidades>0</span></div>
                        <div class="divider"></div>
                        <div class="muted small">Total</div>
                        <div class="total" data-total>R$ 0,00</div>
                        <button class="btn btn-primary" form="form-reserva" style="width:100%;height:42px;margin-top:14px">Fazer pré-reserva</button>
                        <p class="small muted" style="margin-top:10px">O horário fica guardado por {{ $cfg['prazo_horas'] }} horas enquanto você faz o Pix e envia o comprovante.</p>
                    @endif
                </div>
            </section>
        </aside>
    </div>
</x-dynamic-component>
