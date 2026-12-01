{{-- Linha do tempo do status da reserva online. $ro --}}
@php
    $s = $ro->status;
    $falhou = in_array($s, ['cancelada', 'expirada']);
    $etapas = [
        ['Pré-reserva feita', $ro->created_at->format('d/m/Y H:i'), true],
        ['Pagamento enviado', $ro->comprovante_em?->format('d/m/Y H:i') ?? 'Envie o comprovante do Pix', in_array($s, ['em_analise', 'confirmada']) || (bool) $ro->comprovante_em],
        ['Pagamento conferido', $ro->confirmada_em ? $ro->confirmada_em->format('d/m/Y H:i') : 'A equipe confere em horário comercial', $s === 'confirmada'],
        ['Na agenda da Inova', $s === 'confirmada' ? 'Reserva garantida' : '—', $s === 'confirmada'],
    ];
    $atual = collect($etapas)->search(fn ($e) => ! $e[2]);
@endphp
<ul class="timeline-status">
    @foreach ($etapas as $i => [$t, $d, $feito])
        @php $classe = $feito ? 'done' : (! $falhou && $i === $atual ? 'now' : ''); @endphp
        <li class="{{ $classe }}">
            <span class="dot">@if($feito)<x-icon name="check" />@else{{ $i + 1 }}@endif</span>
            <div><div class="t">{{ $t }}</div><div class="d">{{ $d }}</div></div>
        </li>
    @endforeach
    @if ($falhou)
        <li class="fail">
            <span class="dot"><x-icon name="x" /></span>
            <div><div class="t">{{ $ro->status_label }}</div><div class="d">{{ $s === 'expirada' ? 'O prazo para pagamento terminou e o horário foi liberado.' : ($ro->motivo_cancelamento ?: '') }}</div></div>
        </li>
    @endif
</ul>
