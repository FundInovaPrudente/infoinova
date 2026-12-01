<x-layout title="Relatórios">
    <x-page-head title="Relatórios" sub="Escolha um relatório. Todos podem ser exportados para Excel (CSV) e impressos." />
    <div class="grid-3">
        @foreach ([
            ['relatorios.reservas', 'clipboard', 'Reservas e ocupação', 'Reservas por período, sala e pagamento, com receita confirmada e pendente.'],
            ['relatorios.afastamentos', 'user-off', 'Afastamentos', 'Dias de afastamento por tipo e por colaborador no período.'],
            ['relatorios.eventos', 'megaphone', 'Eventos', 'Eventos realizados, por tipo, com inscritos e participantes.'],
        ] as [$rota, $icone, $titulo, $texto])
            <a href="{{ route($rota) }}" class="card card-body" style="display:flex;flex-direction:column;gap:8px">
                <x-icon :name="$icone" width="22" height="22" style="color:var(--ink-2)" />
                <h3 style="font-size:15px;font-weight:600">{{ $titulo }}</h3>
                <p class="muted small">{{ $texto }}</p>
            </a>
        @endforeach
    </div>
</x-layout>
