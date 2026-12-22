{{-- Chave para habilitar/desabilitar a sala para reserva. Desabilitar abre um diálogo com motivo e previsão. --}}
@php $uid = 'disp-'.$sala->id; @endphp
<div class="sala-switch" data-sala-toggle>
    <form method="POST" action="{{ route('salas.disponibilidade', $sala) }}" data-ligar>
        @csrf @method('PATCH')
        <input type="hidden" name="disponivel" value="1">
    </form>
    <label class="switch" title="{{ $sala->disponivel ? 'Desabilitar para reserva' : 'Habilitar para reserva' }}">
        <input type="checkbox" @checked($sala->disponivel) data-switch aria-label="Disponível para reserva">
        <span class="switch-track"><span class="switch-thumb"></span></span>
        <span class="switch-text">{{ $sala->disponivel ? 'Disponível para reserva' : 'Desabilitada' }}</span>
    </label>

    <dialog class="modal" id="{{ $uid }}">
        <form method="POST" action="{{ route('salas.disponibilidade', $sala) }}">
            @csrf @method('PATCH')
            <input type="hidden" name="disponivel" value="0">
            <h3>Desabilitar {{ $sala->nome }}?</h3>
            <p class="muted small">A sala deixa de aceitar novas reservas — da equipe e online. As reservas que já existem continuam na agenda e passam a aparecer com aviso.</p>
            @isset($futuras)
                @if ($futuras)<p class="small" style="color:var(--warn)"><b>{{ $futuras }} {{ $futuras == 1 ? 'data reservada' : 'datas reservadas' }}</b> daqui para frente nesta sala.</p>@endif
            @endisset
            <div class="form-grid" style="margin-top:12px">
                <div class="field col-12"><label>Motivo <span class="muted">(opcional)</span></label><input class="input" name="motivo" maxlength="255" placeholder="Ex.: Manutenção do ar-condicionado"></div>
                <div class="field col-6"><label>Previsão de volta <span class="muted">(opcional)</span></label><input class="input" type="date" name="previsao" min="{{ today()->toDateString() }}"></div>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-ghost" data-modal-close>Cancelar</button>
                <button class="btn btn-danger">Desabilitar sala</button>
            </div>
        </form>
    </dialog>
</div>
