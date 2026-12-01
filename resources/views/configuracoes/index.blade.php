<x-layout title="Configurações">
    <x-page-head title="Configurações" sub="Listas usadas nos cadastros e permissões por função" />
    <div class="grid-3" style="margin-bottom:24px">
        @foreach ($cadastros as $c)
            <a href="{{ route('configuracoes.show', $c->slug) }}" class="card card-body" style="display:flex;flex-direction:column;gap:6px">
                <div style="display:flex;justify-content:space-between"><h3 style="font-size:15px;font-weight:600">{{ $c->titulo }}</h3><span class="mono muted">{{ $c->total }}</span></div>
                <p class="muted small">{{ $c->descricao }}</p>
            </a>
        @endforeach
    </div>
    <section class="card">
        <div class="card-head"><h2>Funções e acessos</h2><span class="hint">Definidos em config/infoinova.php</span></div>
        <table class="table">
            <thead><tr><th>Função</th><th class="right">Pessoas</th><th>Acessa</th></tr></thead>
            <tbody>
            @foreach ($funcoes as $f)
                @php $mods = config('infoinova.permissoes.'.$f->funcao, []); @endphp
                <tr>
                    <td class="primary">{{ $f->titulo }}</td>
                    <td class="right mono">{{ $f->usuarios_count }}</td>
                    <td>
                        @if (in_array('*', $mods))
                            <span class="chip">Tudo</span>
                        @elseif ($mods)
                            <div class="chips">@foreach ($mods as $m)<span class="chip">{{ config('infoinova.modulos.'.$m) }}</span>@endforeach</div>
                        @else
                            <span class="muted small">Sem acesso ao sistema interno</span>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </section>
</x-layout>
