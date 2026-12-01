<x-layout title="Vistoria">
    <x-page-head :title="'Vistoria de '.$vistoria->data->format('d/m/Y')" :sub="substr($vistoria->horario_inicio, 0, 5).'–'.substr($vistoria->horario_termino, 0, 5).' · '.$vistoria->usuario?->nome_exibicao" :crumbs="['Vistorias' => route('vistorias.index')]">
        <x-slot:actions>
            <button class="btn" onclick="window.print()"><x-icon name="printer" /> Imprimir</button>
            <a class="btn" href="{{ route('vistorias.edit', $vistoria) }}"><x-icon name="pencil" /> Editar</a>
            <form method="POST" action="{{ route('vistorias.destroy', $vistoria) }}" data-confirm="Excluir esta vistoria?">@csrf @method('DELETE')<button class="btn btn-danger btn-icon" title="Excluir"><x-icon name="trash" /></button></form>
        </x-slot:actions>
    </x-page-head>
    <div class="grid-2">
        @foreach (\App\Models\Vistoria::AREAS as $campo => $label)
            <section class="card">
                <div class="card-head"><h3>{{ $label }}</h3></div>
                <div class="card-body text-block {{ filled($vistoria->$campo) ? '' : 'muted' }}">{{ $vistoria->$campo ?: 'Sem ocorrências registradas.' }}</div>
            </section>
        @endforeach
    </div>
    @if ($vistoria->outras_observacoes)
        <section class="card" style="margin-top:18px"><div class="card-head"><h3>Outras observações</h3></div><div class="card-body text-block">{{ $vistoria->outras_observacoes }}</div></section>
    @endif
    <p class="small muted" style="margin-top:14px">Recebeu o turno de {{ $vistoria->anterior?->nome_exibicao ?? '—' }}.</p>
</x-layout>
