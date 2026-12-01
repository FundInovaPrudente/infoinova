<x-layout :title="$sala->exists ? 'Editar sala' : 'Nova sala'">
    <x-page-head :title="$sala->exists ? $sala->nome : 'Nova sala'" :crumbs="['Salas' => route('salas.index')]" />
    <form method="POST" action="{{ $sala->exists ? route('salas.update', $sala) : route('salas.store') }}" class="card">
        @csrf @if ($sala->exists) @method('PUT') @endif
        <div class="card-body form-grid">
            <x-input name="nome" label="Nome" :value="$sala->nome" col="col-6" required maxlength="45" />
            <x-select name="localizacao" label="Localização" :options="['BLOCO A' => 'Bloco A', 'BLOCO B' => 'Bloco B', 'BLOCO C' => 'Bloco C']" :value="$sala->localizacao" placeholder="—" col="col-3" />
            <x-input name="capacidade" type="number" min="0" label="Capacidade" :value="$sala->capacidade" col="col-3" />
            <x-input name="valor_hora" label="Valor por hora (R$)" :value="$sala->valor_hora" col="col-3" placeholder="0,00" />
            <x-input name="valor_periodo" label="Valor por período (R$)" :value="$sala->valor_periodo" col="col-3" placeholder="0,00" />
            <x-select name="iluminacao" label="Iluminação" :options="['fria' => 'Fria', 'quente' => 'Quente', 'mista' => 'Mista']" :value="$sala->iluminacao" placeholder="—" col="col-3" />
            <div class="col-3"></div>
            <x-input name="qtd_cadeiras" type="number" min="0" label="Cadeiras" :value="$sala->qtd_cadeiras" col="col-3" />
            <x-input name="qtd_mesas" type="number" min="0" label="Mesas" :value="$sala->qtd_mesas" col="col-3" />
            <x-input name="qtd_computadores" type="number" min="0" label="Computadores" :value="$sala->qtd_computadores" col="col-3" />
            <x-input name="qtd_caixa_som" type="number" min="0" label="Caixas de som" :value="$sala->qtd_caixa_som" col="col-3" />
            <div class="col-12">
                <span class="label">Recursos</span>
                <div class="checks">
                    @foreach (['climatizacao' => 'Climatizada', 'projetor' => 'Projetor', 'frigobar' => 'Frigobar', 'cadeira_apoio' => 'Cadeira de apoio', 'st_disponibilidade' => 'Disponível para reserva'] as $c => $l)
                        <label class="check"><input type="checkbox" name="{{ $c }}" value="1" @checked(old($c, $sala->$c))> {{ $l }}</label>
                    @endforeach
                </div>
            </div>
            <x-textarea name="observacoes" label="Observações" :value="$sala->observacoes" rows="3" maxlength="255" />
        </div>
        <div class="card-foot form-actions">
            <a class="btn btn-ghost" href="{{ $sala->exists ? route('salas.show', $sala) : route('salas.index') }}">Cancelar</a>
            <button class="btn btn-primary">Salvar</button>
        </div>
    </form>
</x-layout>
