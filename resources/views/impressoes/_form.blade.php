{{-- Registro rápido na recepção --}}
<section class="card print-form" id="registrar">
    <div class="card-head"><h2>Registrar impressão</h2><span class="hint">Cota por empresa: {{ $limites['dia'] }} folhas por dia · {{ $limites['mes'] }} por mês</span></div>
    <form method="POST" action="{{ route('impressoes.store') }}" class="card-body" data-impressao data-uso="{{ route('impressoes.uso') }}">
        @csrf
        @if (session('excedente'))
            <div class="flash" style="background:var(--warn-bg);color:var(--warn);align-items:flex-start;margin-bottom:14px">
                <x-icon name="alert" />
                <div>
                    <div>{{ session('excedente') }}</div>
                    <label class="check small" style="margin-top:8px;color:var(--ink)"><input type="checkbox" name="confirmar_excedente" value="1"> Registrar mesmo assim, como <b>excedente</b> (anote o motivo na observação)</label>
                </div>
            </div>
        @endif
        <div class="form-grid">
            <x-autocomplete name="empresa_id" label="Empresa" :url="route('busca', 'empresas')" :value="old('empresa_id')" :text="old('empresa_id_texto')" col="col-5" placeholder="Digite o nome da empresa…" />
            <div class="field col-2 @error('folhas') has-error @enderror">
                <label for="f_folhas">Folhas</label>
                <div class="stepper">
                    <button type="button" class="btn btn-icon" data-step="-1" aria-label="Menos uma">−</button>
                    <input id="f_folhas" name="folhas" type="number" min="1" max="1000" value="{{ old('folhas', 1) }}" class="input" required>
                    <button type="button" class="btn btn-icon" data-step="1" aria-label="Mais uma">+</button>
                </div>
                @error('folhas')<div class="error">{{ $message }}</div>@enderror
            </div>
            <x-input name="data" type="date" label="Data" :value="old('data', ($dia ?? today())->toDateString())" :max="today()->toDateString()" col="col-2" />
            <div class="field col-3">
                <label for="f_usuario_id">Quem pediu</label>
                <select id="f_usuario_id" name="usuario_id" class="select" data-pessoas data-old="{{ old('usuario_id') }}">
                    <option value="">Escolha a empresa primeiro</option>
                </select>
            </div>
            <div class="col-12 print-live" data-live hidden>
                <div class="print-live-head"><b data-live-nome></b><span class="small muted">depois desta impressão</span></div>
                <div class="print-live-bars">
                    <div class="cota" data-cota="dia"><div class="cota-top"><span class="cota-label">Hoje</span><span class="cota-num"><b>0</b>/{{ $limites['dia'] }}</span></div><div class="cota-bar"><span></span></div></div>
                    <div class="cota" data-cota="mes"><div class="cota-top"><span class="cota-label">No mês</span><span class="cota-num"><b>0</b>/{{ $limites['mes'] }}</span></div><div class="cota-bar"><span></span></div></div>
                </div>
                <div class="small" data-live-aviso></div>
            </div>
            <x-input name="impresso_por" label="Outra pessoa (se não estiver na lista)" :value="old('impresso_por')" col="col-5" placeholder="Nome de quem pediu" />
            <x-input name="observacao" label="Observação" :value="old('observacao')" col="col-5" placeholder="Opcional" />
            <div class="col-2" style="display:flex;align-items:end"><button class="btn btn-primary" style="width:100%;height:36px">Registrar</button></div>
        </div>
    </form>
</section>
