<?php

namespace App\Http\Controllers;

use App\Models\Afastamento;
use App\Models\EmpresaModalidade;
use App\Models\Evento;
use App\Models\Funcao;
use App\Models\Interesse;
use App\Models\Modalidade;
use App\Models\OrdemServico;
use App\Models\OsSetor;
use App\Models\TipoAfastamento;
use App\Models\TipoEvento;
use App\Models\Usuario;
use Illuminate\Http\Request;

class ConfiguracaoController extends Controller
{
    /** slug => [model, campo, título, descrição, coluna de uso, model de uso, tamanho máx.] */
    private const CADASTROS = [
        'tipos-afastamento' => [TipoAfastamento::class, 'categoria', 'Tipos de afastamento', 'Categorias usadas ao lançar férias, atestados, abonos e licenças.', 'tipo_afastamento_id', Afastamento::class, 45],
        'tipos-evento' => [TipoEvento::class, 'categoria', 'Tipos de evento', 'Classificação dos eventos (palestra, workshop, curso…).', 'tipo_evento_id', Evento::class, 45],
        'modalidades' => [Modalidade::class, 'modalidade', 'Modalidades de empresa', 'Planos de residência e serviços contratados pelas empresas.', 'modalidade_id', EmpresaModalidade::class, 255],
        'setores-os' => [OsSetor::class, 'setor', 'Setores de OS', 'Equipes que recebem ordens de serviço e seus responsáveis.', 'os_setor_id', OrdemServico::class, 45],
        'interesses' => [Interesse::class, 'descricao', 'Áreas de interesse', 'Opções de interesse no cadastro de usuários.', null, null, 45],
    ];

    public function index()
    {
        $cadastros = collect(self::CADASTROS)->map(fn ($c, $slug) => (object) [
            'slug' => $slug, 'titulo' => $c[2], 'descricao' => $c[3], 'total' => $c[0]::count(),
        ]);
        $funcoes = Funcao::withCount('usuarios')->orderBy('id')->get();

        return view('configuracoes.index', compact('cadastros', 'funcoes'));
    }

    public function show(string $cadastro)
    {
        [$model, $campo, $titulo, $descricao, $fk, $uso] = $this->cadastro($cadastro);

        $itens = $model::orderBy($campo)->get()->each(function ($i) use ($fk, $uso) {
            $i->uso = $fk ? $uso::where($fk, $i->id)->count() : null;
        });
        if ($cadastro === 'setores-os') {
            $itens->load('responsaveis');
        }

        return view('configuracoes.show', compact('cadastro', 'campo', 'titulo', 'descricao', 'itens'));
    }

    public function store(Request $request, string $cadastro)
    {
        [$model, $campo, , , , , $max] = $this->cadastro($cadastro);

        if ($cadastro === 'setores-os' && $request->filled('setor_id')) {
            $v = $request->validate(['setor_id' => 'required|exists:os_setores,id', 'usuario_id' => 'required|exists:usuarios,id']);
            OsSetor::findOrFail($v['setor_id'])->responsaveis()->syncWithoutDetaching([$v['usuario_id']]);

            return back()->with('ok', 'Responsável adicionado.');
        }

        $v = $request->validate(['valor' => "required|string|max:$max"]);
        $model::create([$campo => trim($v['valor'])]);

        return back()->with('ok', 'Item adicionado.');
    }

    public function update(Request $request, string $cadastro, int $id)
    {
        [$model, $campo, , , , , $max] = $this->cadastro($cadastro);
        $v = $request->validate(['valor' => "required|string|max:$max"]);
        $model::findOrFail($id)->update([$campo => trim($v['valor'])]);

        return back()->with('ok', 'Item atualizado.');
    }

    public function destroy(Request $request, string $cadastro, int $id)
    {
        [$model, , , , $fk, $uso] = $this->cadastro($cadastro);

        if ($cadastro === 'setores-os' && $request->filled('usuario_id')) {
            OsSetor::findOrFail($id)->responsaveis()->detach($request->integer('usuario_id'));

            return back()->with('ok', 'Responsável removido.');
        }

        // As chaves estrangeiras do banco apagam em cascata: nunca excluir item em uso.
        if ($fk && $uso::where($fk, $id)->exists()) {
            return back()->with('erro', 'Este item está em uso e não pode ser excluído. Renomeie-o, se precisar.');
        }
        $model::findOrFail($id)->delete();

        return back()->with('ok', 'Item excluído.');
    }

    private function cadastro(string $slug): array
    {
        abort_unless(isset(self::CADASTROS[$slug]), 404);

        return self::CADASTROS[$slug];
    }
}
