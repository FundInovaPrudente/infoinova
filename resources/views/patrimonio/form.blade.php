<x-layout :title="$item->exists ? 'Editar material' : 'Cadastrar material'">
    <x-page-head :title="$item->exists ? 'Editar material' : 'Cadastrar material de consumo'" :crumbs="['Patrimônio' => route('patrimonio.index')] + ($item->exists ? [$item->sala?->nome => route('patrimonio.sala', $item->sala_id)] : [])" />
    <form method="POST" action="{{ $item->exists ? route('patrimonio.update', $item) : route('patrimonio.store') }}" class="card" style="max-width:760px">
        @csrf @if ($item->exists) @method('PUT') @endif
        <div class="card-body form-grid">
            <x-input name="titulo" label="Título do material" :value="$item->titulo" col="col-12" required placeholder="Ex.: Projetor Epson, Mesa de reunião, Cadeira" autofocus />
            <x-select name="sala_id" label="Sala" :options="$salas" :value="$item->sala_id" placeholder="Escolha a sala…" col="col-8" required />
            <x-input name="quantidade" type="number" min="1" label="Quantidade" :value="$item->quantidade" col="col-4" />
            <div class="col-12 field @error('estado') has-error @enderror">
                <span class="label">Estado de conservação</span>
                <div class="periods">
                    @foreach ($estados as $k => [$label])
                        <label class="period"><input type="radio" name="estado" value="{{ $k }}" @checked(old('estado', $item->estado) === $k)><span>{{ $label }}</span></label>
                    @endforeach
                </div>
                @error('estado')<div class="error">{{ $message }}</div>@enderror
            </div>
            <x-input name="observacao" label="Observação" :value="$item->observacao" col="col-12" placeholder="Opcional (marca, número de patrimônio, defeito…)" />
        </div>
        <div class="card-foot form-actions" style="justify-content:space-between">
            @if ($item->exists)
                <span class="small muted">Cadastrado por {{ $item->created_by ?? '—' }} · alterado por {{ $item->updated_by ?? '—' }}</span>
            @else
                <span class="small muted">Depois de salvar, o formulário continua aberto para cadastrar o próximo.</span>
            @endif
            <div class="actions">
                <a class="btn btn-ghost" href="{{ $item->exists ? route('patrimonio.sala', $item->sala_id) : route('patrimonio.index') }}">Cancelar</a>
                <button class="btn btn-primary">Salvar</button>
            </div>
        </div>
    </form>
</x-layout>
