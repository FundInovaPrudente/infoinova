<x-layout :title="$visita->titulo">
    <x-page-head :title="$visita->titulo" :sub="$visita->responsavel" :crumbs="['Visitas técnicas' => route('visitas.index')]">
        <x-slot:actions>
            <a class="btn" href="{{ route('visitas.edit', $visita) }}"><x-icon name="pencil" /> Editar</a>
            <form method="POST" action="{{ route('visitas.destroy', $visita) }}" data-confirm="Excluir esta visita?">@csrf @method('DELETE')<button class="btn btn-danger btn-icon" title="Excluir"><x-icon name="trash" /></button></form>
        </x-slot:actions>
    </x-page-head>
    <div class="split">
        <section class="card">
            <div class="card-head"><h2>Datas</h2></div>
            <table class="table">
                <thead><tr><th>Data</th><th>Horário</th><th>Sala</th><th></th></tr></thead>
                <tbody>
                @foreach ($visita->datas as $d)
                    <tr>
                        <td class="mono">{{ $d->data->format('d/m/Y') }} <span class="muted">{{ $d->data->translatedFormat('D') }}</span></td>
                        <td class="mono">{{ $d->horario }}</td>
                        <td>{{ $d->sala?->nome ?? '—' }}</td>
                        <td class="right">@if($d->cancelada)<x-status valor="cancelado" />@endif</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </section>
        <section class="card">
            <div class="card-head"><h2>Detalhes</h2></div>
            <div class="card-body">
                <dl class="dl" style="grid-template-columns:110px 1fr">
                    <dt>Participantes</dt><dd class="mono">{{ $visita->qtd_participantes ?? '—' }}</dd>
                    <dt>Empresa</dt><dd>{{ $visita->empresa?->nome ?? '—' }}</dd>
                    @if ($visita->setor)<dt>Setor</dt><dd>{{ $visita->setor->setor }}</dd>@endif
                    @if ($visita->usuario)<dt>Pessoa</dt><dd>{{ $visita->usuario->nome_exibicao }}</dd>@endif
                </dl>
                @if ($visita->observacoes)<div class="divider"></div><p class="text-block">{{ $visita->observacoes }}</p>@endif
            </div>
        </section>
    </div>
</x-layout>
