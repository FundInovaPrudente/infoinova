<x-layout :title="'Editar '.$espaco->nome">
    <x-page-head :title="$espaco->nome" sub="Como este espaço aparece na reserva online" :crumbs="['Reservas online' => route('reservas-online.index'), 'Espaços' => route('reservas-online.espacos')]">
        <x-slot:actions><a class="btn" href="{{ route('reservar.espaco', $espaco) }}" target="_blank">Ver página</a></x-slot:actions>
    </x-page-head>
    <form method="POST" enctype="multipart/form-data" action="{{ route('reservas-online.espacos.update', $espaco) }}" class="stack">
        @csrf @method('PUT')
        <section class="card">
            <div class="card-head"><h2>Vitrine</h2></div>
            <div class="card-body form-grid">
                <x-input name="nome" label="Nome" :value="$espaco->nome" col="col-6" required />
                <x-input name="capacidade" label="Capacidade (texto)" :value="$espaco->capacidade" col="col-3" placeholder="Ex.: 30 lugares" />
                <x-input name="ordem" type="number" min="0" label="Ordem na lista" :value="$espaco->ordem" col="col-3" />
                <x-textarea name="descricao" label="Descrição" :value="$espaco->descricao" rows="3" />
            </div>
        </section>
        <section class="card">
            <div class="card-head"><h2>Preço e agenda</h2></div>
            <div class="card-body form-grid">
                <x-select name="cobranca" label="Cobrança" :options="['periodo' => 'Por período (manhã, tarde, noite)', 'hora' => 'Por hora']" :value="$espaco->cobranca" col="col-4" />
                <x-input name="valor" label="Valor (R$)" :value="number_format((float) $espaco->valor, 2, ',', '.')" col="col-3" required />
                <div class="col-5"></div>
                <x-textarea name="observacao_preco" label="Observação de preço (opcional)" :value="$espaco->observacao_preco" rows="2" />
                <div class="col-12 field @error('salas') has-error @enderror">
                    <span class="label">Salas da agenda que atendem este espaço</span>
                    <div class="checks">
                        @foreach ($salas as $id => $nome)
                            <label class="check"><input type="checkbox" name="salas[]" value="{{ $id }}" @checked(in_array($id, old('salas', $espaco->salas ?? [])))> {{ $nome }}</label>
                        @endforeach
                    </div>
                    <div class="help">Se marcar mais de uma (ex.: as 3 salas de reunião), o sistema usa a primeira que estiver livre.</div>
                    @error('salas')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="col-12 checks">
                    <label class="check"><input type="checkbox" name="ativo" value="1" @checked(old('ativo', $espaco->ativo))> Aparece na vitrine</label>
                    <label class="check"><input type="checkbox" name="reserva_online" value="1" @checked(old('reserva_online', $espaco->reserva_online))> Aceita reserva online</label>
                </div>
                <x-input name="motivo_sem_reserva" label="Texto quando não aceita reserva online" :value="$espaco->motivo_sem_reserva" col="col-8" placeholder="Ex.: Somente para eventos internos" />
            </div>
        </section>
        <section class="card">
            <div class="card-head"><h2>Fotos</h2><span class="hint">A primeira foto é a capa</span></div>
            <div class="card-body">
                <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:10px;margin-bottom:14px">
                    @foreach ($espaco->fotos ?? [] as $i => $f)
                        <label class="card" style="overflow:hidden;cursor:pointer">
                            <img src="{{ $espaco->fotos_url[$i] }}" alt="" style="width:100%;aspect-ratio:16/10;object-fit:cover">
                            <span class="check small" style="padding:8px"><input type="checkbox" name="remover_fotos[]" value="{{ $f }}"> Remover</span>
                        </label>
                    @endforeach
                </div>
                <label class="label" for="fotos_novas">Adicionar fotos</label>
                <input type="file" id="fotos_novas" name="fotos_novas[]" accept="image/*" multiple class="input" style="padding-top:6px">
                @error('fotos_novas.*')<div class="error small" style="color:var(--bad)">{{ $message }}</div>@enderror
            </div>
            <div class="card-foot form-actions">
                <a class="btn btn-ghost" href="{{ route('reservas-online.espacos') }}">Cancelar</a>
                <button class="btn btn-primary">Salvar</button>
            </div>
        </section>
    </form>
</x-layout>
