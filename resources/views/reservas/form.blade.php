@php
    $editando = $reserva->exists;
    $simNao = ['NÃO' => 'Não', 'SIM' => 'Sim'];
@endphp
<x-layout :title="$editando ? 'Editar reserva' : 'Nova reserva'">
    <x-page-head :title="$editando ? 'Editar reserva' : 'Nova reserva'" :crumbs="['Reservas' => route('reservas.index')] + ($editando ? ['#'.$reserva->id => route('reservas.show', $reserva)] : [])" />

    <form method="POST" enctype="multipart/form-data" action="{{ $editando ? route('reservas.update', $reserva) : route('reservas.store') }}" class="stack">
        @csrf
        @if ($editando) @method('PUT') @endif

        <section class="card">
            <div class="card-head"><h2>Reserva</h2></div>
            <div class="card-body form-grid">
                <x-input name="tematica" label="Temática / título" :value="$reserva->tematica" col="col-8" required maxlength="255" />
                <x-select name="sala_id" label="Sala" :options="$salas->mapWithKeys(fn ($s) => [$s->id => $s->nome.($s->disponivel ? '' : ' — desabilitada')])" :value="$reserva->sala_id" placeholder="Escolha…" col="col-4" required
                    :help="$reserva->sala && ! $reserva->sala->disponivel ? 'Esta sala está desabilitada para reserva. '.($reserva->sala->aviso_indisponivel ?? '') : null" />
                <x-autocomplete name="empresa_id" label="Empresa" :url="route('busca', 'empresas')" :value="$reserva->empresa_id" :text="$reserva->empresa?->nome" col="col-4" />
                <x-autocomplete name="setor_id" label="Setor da empresa" :url="route('busca', 'setores')" :value="$reserva->setor_id" :text="$reserva->setor?->setor" depends="f_empresa_id" col="col-4" help="Opcional. Ex.: secretarias da Prefeitura." />
                <x-autocomplete name="usuario_id" label="Pessoa responsável" :url="route('busca', 'usuarios')" :value="$reserva->usuario_id" :text="$reserva->usuario?->nome_exibicao" col="col-4" help="Para reservas de pessoa física." />
                <x-input name="contato_nome" label="Contato" :value="$reserva->contato_nome" col="col-4" />
                <x-input name="contato_telefone" label="Telefone do contato" :value="$reserva->contato_telefone" col="col-4" />
                <x-select name="evento_id" label="Evento vinculado" :options="$eventos" :value="$reserva->evento_id" placeholder="Nenhum" col="col-4" />
            </div>
        </section>

        <section class="card">
            <div class="card-head"><h2>Datas e horários</h2><span class="hint">Escolha um período ou deixe “Horário livre” e informe início e término.</span></div>
            <div class="card-body form-grid">
                @include('partials.datas', ['modo' => 'reserva'])
            </div>
        </section>

        <section class="card">
            <div class="card-head"><h2>Valores</h2></div>
            <div class="card-body form-grid">
                <x-input name="valor_reserva" label="Valor (hora/período)" :value="$reserva->valor_reserva" col="col-3" inputmode="decimal" placeholder="0,00" required />
                <x-input name="valor_extra" label="Extras" :value="$reserva->valor_extra" col="col-3" inputmode="decimal" placeholder="0,00" />
                <x-input name="valor_desconto" label="Desconto" :value="$reserva->valor_desconto" col="col-3" inputmode="decimal" placeholder="0,00" />
                <x-input name="valor_total" label="Total" :value="$reserva->valor_total" col="col-3" inputmode="decimal" placeholder="0,00" required />
                <x-select name="st_pagamento" label="Pagamento" :options="config('infoinova.pagamento_status')" :value="$reserva->st_pagamento" col="col-3" />
                <x-select name="cedido" label="Espaço cedido" :options="$simNao" :value="$reserva->cedido" col="col-3" />
                <x-select name="st_uso_proprio" label="Uso próprio da Inova" :options="$simNao" :value="$reserva->st_uso_proprio" col="col-3" />
            </div>
        </section>

        <section class="card">
            <div class="card-head"><h2>Detalhes</h2></div>
            <div class="card-body form-grid">
                <x-input name="qtd_inscritos" type="number" min="0" label="Inscritos" :value="$reserva->qtd_inscritos" col="col-3" />
                <x-input name="qtd_participantes" type="number" min="0" label="Participantes" :value="$reserva->qtd_participantes" col="col-3" />
                <div class="field col-6 @error('anexo') has-error @enderror">
                    <label for="f_anexo">Anexo {{ $reserva->anexo ? '(substituir)' : '' }}</label>
                    <input type="file" id="f_anexo" name="anexo" class="input" style="padding-top:6px">
                    @error('anexo')<div class="error">{{ $message }}</div>@enderror
                </div>
                <x-textarea name="observacoes" label="Observações" :value="$reserva->observacoes" maxlength="255" rows="3" />
            </div>
            <div class="card-foot form-actions">
                <a class="btn btn-ghost" href="{{ $editando ? route('reservas.show', $reserva) : route('reservas.index') }}">Cancelar</a>
                <button class="btn btn-primary">{{ $editando ? 'Salvar alterações' : 'Criar reserva' }}</button>
            </div>
        </section>
    </form>
</x-layout>
