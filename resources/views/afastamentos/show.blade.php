@php use App\Support\Formata; @endphp
<x-layout title="Afastamento">
    <div class="crumb"><a href="{{ route('afastamentos.index') }}">Afastamentos</a></div>
    <div class="page-head">
        <div class="person" style="gap:14px">
            <x-avatar :usuario="$afastamento->usuario" size="lg" />
            <div>
                <h1 style="font-size:22px;font-weight:600;letter-spacing:-.02em">{{ $afastamento->usuario?->nome_exibicao }}</h1>
                <p class="sub muted">{{ $afastamento->tipo?->categoria }}</p>
            </div>
        </div>
        <div class="actions">
            <a class="btn" href="{{ route('afastamentos.edit', $afastamento) }}"><x-icon name="pencil" /> Editar</a>
            <form method="POST" action="{{ route('afastamentos.destroy', $afastamento) }}" data-confirm="Excluir este afastamento?">@csrf @method('DELETE')<button class="btn btn-danger btn-icon" title="Excluir"><x-icon name="trash" /></button></form>
        </div>
    </div>
    <div class="split">
        <section class="card">
            <div class="card-head"><h2>Em {{ $afastamento->data_inicio->year }}</h2><a class="link small" href="{{ route('afastamentos.index', ['usuario' => $afastamento->usuario_id]) }}">Histórico completo</a></div>
            <table class="table"><tbody>
            @foreach ($noAno as $a)
                <tr class="row-link" data-href="{{ route('afastamentos.show', $a) }}" @if($a->id === $afastamento->id) style="background:var(--surface-2)" @endif>
                    <td>{{ mb_convert_case(mb_strtolower($a->tipo?->categoria ?? ''), MB_CASE_TITLE) }}</td>
                    <td class="mono nowrap">{{ $a->data_inicio->format('d/m') }}@if($a->data_termino && ! $a->data_termino->equalTo($a->data_inicio)) – {{ $a->data_termino->format('d/m') }}@endif</td>
                    <td class="right">{{ $a->duracao }}</td>
                </tr>
            @endforeach
            </tbody></table>
        </section>
        <section class="card">
            <div class="card-head"><h2>Registro</h2></div>
            <div class="card-body">
                <dl class="dl" style="grid-template-columns:100px 1fr">
                    <dt>Início</dt><dd class="mono">{{ $afastamento->data_inicio->format('d/m/Y') }}</dd>
                    <dt>Término</dt><dd class="mono">{{ Formata::data($afastamento->data_termino) }}</dd>
                    <dt>Duração</dt><dd>{{ $afastamento->duracao }}</dd>
                    <dt>Lançado por</dt><dd>{{ $afastamento->created_by ?: '—' }}<div class="small muted">{{ Formata::data($afastamento->created, 'd/m/Y H:i') }}</div></dd>
                </dl>
                @if ($afastamento->arquivo)
                    <div class="divider"></div>
                    @if ($afastamento->arquivo_url)
                        <a class="btn btn-sm" href="{{ $afastamento->arquivo_url }}" target="_blank"><x-icon name="paperclip" /> Ver comprovante</a>
                    @else
                        <span class="small muted">{{ $afastamento->arquivo }} (arquivo do sistema antigo)</span>
                    @endif
                @endif
            </div>
        </section>
    </div>
</x-layout>
