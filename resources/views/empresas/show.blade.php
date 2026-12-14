@php use App\Support\Formata; @endphp
<x-layout :title="$empresa->nome">
    <x-page-head :title="$empresa->nome" :sub="$empresa->razao_social !== $empresa->nome ? $empresa->razao_social : $empresa->cnpj" :crumbs="['Empresas' => route('empresas.index')]">
        <x-slot:actions>
            @if ($empresa->st_pendencia)<span class="badge warn">Pendência</span>@endif
            @unless ($empresa->st_ativo)<x-status valor="inativo" />@endunless
            <a class="btn" href="{{ route('empresas.edit', $empresa) }}"><x-icon name="pencil" /> Editar</a>
            @if ($empresa->st_ativo)
                <form method="POST" action="{{ route('empresas.destroy', $empresa) }}" data-confirm="Desativar esta empresa?">@csrf @method('DELETE')<button class="btn btn-danger">Desativar</button></form>
            @endif
        </x-slot:actions>
    </x-page-head>

    <div class="split">
        <div class="stack">
            <section class="card">
                <div class="card-head"><h2>Modalidades contratadas</h2></div>
                @if ($empresa->contratos->isNotEmpty())
                <table class="table">
                    <thead><tr><th>Modalidade</th><th>Período</th><th>Vencimento</th><th>Pagamento</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($empresa->contratos as $c)
                        <tr>
                            <td><x-modalidade :modalidade="$c->modalidade" /></td>
                            <td class="mono nowrap">{{ Formata::data($c->data_inicio) }} – {{ $c->data_termino ? Formata::data($c->data_termino) : 'atual' }}</td>
                            <td class="mono">{{ $c->dia_vencimento ? 'dia '.$c->dia_vencimento : '—' }}</td>
                            <td>{{ ['pre-pago' => 'Pré-pago', 'pos-pago' => 'Pós-pago'][$c->tipo_pagamento] ?? '—' }}</td>
                            <td class="right"><form method="POST" action="{{ route('empresas.contratos.destroy', [$empresa, $c]) }}" data-confirm="Remover esta modalidade?">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm btn-icon" title="Remover"><x-icon name="x" /></button></form></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                @endif
                <form method="POST" action="{{ route('empresas.contratos.store', $empresa) }}" class="card-foot form-grid" style="align-items:end">
                    @csrf
                    <x-select name="modalidade_id" label="Modalidade" :options="$modalidades" col="col-3" />
                    <x-input name="data_inicio" type="date" label="Início" col="col-3" required />
                    <x-input name="data_termino" type="date" label="Término" col="col-2" />
                    <x-input name="dia_vencimento" type="number" min="0" max="31" label="Venc." :value="10" col="col-1" />
                    <x-select name="tipo_pagamento" label="Pagamento" :options="['pre-pago' => 'Pré', 'pos-pago' => 'Pós']" placeholder="—" col="col-2" />
                    <div class="col-1"><button class="btn btn-icon" title="Adicionar"><x-icon name="plus" /></button></div>
                </form>
            </section>

            <section class="card">
                <div class="card-head"><h2>Reservas</h2><span class="hint">{{ $totalReservas }} no total</span></div>
                @forelse ($reservas as $r)
                    @if ($loop->first)<table class="table"><tbody>@endif
                    <tr class="row-link" data-href="{{ route('reservas.show', $r) }}">
                        <td><a class="primary" href="{{ route('reservas.show', $r) }}">{{ $r->titulo }}</a><div class="sub">{{ $r->sala?->nome }}</div></td>
                        <td class="mono">{{ Formata::data($r->datas_max_data) }}</td>
                        <td class="right"><x-status :valor="$r->st_pagamento" /></td>
                    </tr>
                    @if ($loop->last)</tbody></table>@endif
                @empty
                    <x-empty icon="clipboard">Nenhuma reserva desta empresa.</x-empty>
                @endforelse
                @if ($totalReservas > 10)<div class="card-foot"><a class="link small" href="{{ route('reservas.index', ['q' => $empresa->nome_fantasia, 'quando' => 'todas']) }}">Ver todas</a></div>@endif
            </section>

            <section class="card">
                <div class="card-head"><h2>Pessoas vinculadas</h2><span class="hint">{{ $empresa->usuarios->count() }}{{ $empresa->usuarios->count() >= 50 ? '+' : '' }}</span></div>
                @forelse ($empresa->usuarios as $u)
                    @if ($loop->first)<ul class="people">@endif
                    <li>
                        <x-avatar :usuario="$u" size="sm" />
                        <div class="person-text" style="flex:1"><a class="primary" href="{{ route('usuarios.show', $u) }}">{{ $u->nome_exibicao }}</a><div class="small muted">{{ $u->email }}</div></div>
                        <span class="small muted">{{ $u->funcao?->titulo }}</span>
                    </li>
                    @if ($loop->last)</ul>@endif
                @empty
                    <x-empty icon="users">Nenhuma pessoa vinculada.</x-empty>
                @endforelse
            </section>
        </div>

        <div class="stack">
            <section class="card">
                <div class="card-head"><h2>Dados</h2></div>
                <div class="card-body">
                    <dl class="dl" style="grid-template-columns:90px 1fr">
                        <dt>CNPJ</dt><dd class="mono">{{ $empresa->cnpj ?: '—' }}</dd>
                        <dt>E-mail</dt><dd style="word-break:break-all">{{ $empresa->email ?: '—' }}</dd>
                        <dt>Telefone</dt><dd class="mono">{{ $empresa->telefone ?: '—' }}</dd>
                        <dt>Atividade</dt><dd class="small">{{ $empresa->atividade_principal ?: '—' }}</dd>
                        <dt>Endereço</dt><dd>{{ collect([$empresa->logradouro, $empresa->numero, $empresa->complemento])->filter()->join(', ') ?: '—' }}<div class="small muted">{{ collect([$empresa->bairro, $empresa->municipio, $empresa->estado])->filter()->join(' · ') }}</div></dd>
                    </dl>
                </div>
            </section>
            @if ($impressao)
                @php $lim = \App\Models\Impressao::limites(); @endphp
                <section class="card">
                    <div class="card-head"><h2>Impressões</h2><a class="link small" href="{{ route('impressoes.index', ['visao' => 'historico', 'empresa' => $empresa->id]) }}">Histórico</a></div>
                    <div class="card-body print-live-bars">
                        <x-cota :usado="$impressao['dia']" :limite="$lim['dia']" rotulo="Hoje" />
                        <x-cota :usado="$impressao['mes']" :limite="$lim['mes']" rotulo="No mês" />
                    </div>
                </section>
            @endif
            <section class="card">
                <div class="card-head"><h2>Setores</h2></div>
                @if ($empresa->setores->isNotEmpty())
                <ul class="log">
                    @foreach ($empresa->setores as $s)
                        <li style="display:flex;justify-content:space-between;gap:8px;align-items:center;padding:8px 18px">
                            <span>{{ $s->setor }}</span>
                            <form method="POST" action="{{ route('empresas.setores.destroy', [$empresa, $s]) }}" data-confirm="Remover o setor {{ $s->setor }}?">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm btn-icon" title="Remover"><x-icon name="x" /></button></form>
                        </li>
                    @endforeach
                </ul>
                @endif
                <form method="POST" action="{{ route('empresas.setores.store', $empresa) }}" class="card-foot" style="display:flex;gap:6px">
                    @csrf
                    <input name="setor" class="input" placeholder="Novo setor" required>
                    <button class="btn btn-icon" title="Adicionar"><x-icon name="plus" /></button>
                </form>
            </section>
        </div>
    </div>
</x-layout>
