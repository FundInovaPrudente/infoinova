<x-layout title="Minhas impressões">
    <x-page-head title="Minhas impressões" :sub="$empresa ? $empresa->nome : null" />
    @if (! $empresa)
        <div class="card"><x-empty icon="printer">Seu cadastro não está ligado a nenhuma empresa. Fale com a recepção da Inova.</x-empty></div>
    @else
        <div class="grid-2" style="margin-bottom:18px">
            <section class="card card-body">
                <div class="kind" style="margin-bottom:8px">Hoje · {{ today()->format('d/m') }}</div>
                <x-cota :usado="$uso['dia']" :limite="$limites['dia']" grande />
            </section>
            <section class="card card-body">
                <div class="kind" style="margin-bottom:8px">{{ ucfirst(today()->translatedFormat('F')) }}</div>
                <x-cota :usado="$uso['mes']" :limite="$limites['mes']" grande />
            </section>
        </div>
        <p class="small muted" style="margin:-6px 0 18px">Sua empresa pode imprimir até <b>{{ $limites['dia'] }} folhas por dia</b> e <b>{{ $limites['mes'] }} por mês</b>. Para imprimir, procure a recepção.</p>
        <p class="small muted" style="margin:-6px 0 18px">Após atingir o limite, o valor adicional por folha é de <b>R$ 0,50.</b></p>
        <section class="card">
            <div class="card-head"><h2>Últimas impressões</h2>
                <span class="hint">@foreach ($meses as $m => $total){{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $m)->translatedFormat('M') }}: {{ $total }}@if(! $loop->last) · @endif @endforeach</span>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Data</th><th class="right">Folhas</th><th>Quem pediu</th></tr></thead>
                    <tbody>
                    @forelse ($registros as $r)
                        <tr>
                            <td class="mono">{{ $r->data->format('d/m/Y') }}</td>
                            <td class="right mono" style="font-weight:600">{{ $r->folhas }}</td>
                            <td>{{ $r->quem ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3"><x-empty icon="printer">Nenhuma impressão nos últimos meses.</x-empty></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</x-layout>
