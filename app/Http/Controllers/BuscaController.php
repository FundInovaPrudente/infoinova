<?php

namespace App\Http\Controllers;

use App\Models\Empresa;
use App\Models\Setor;
use App\Models\Usuario;
use Illuminate\Http\Request;

class BuscaController extends Controller
{
    public function __invoke(Request $request, string $tipo)
    {
        $q = trim((string) $request->query('q'));
        $like = '%'.$q.'%';

        $itens = match ($tipo) {
            'usuarios' => Usuario::query()
                ->when($request->boolean('colaboradores'), fn ($b) => $b->colaboradores())
                ->where(fn ($b) => $b->where('nome', 'like', $like)->orWhere('email', 'like', $like)->orWhere('cpf', 'like', $like))
                ->orderBy('nome')->limit(12)->get()
                ->map(fn ($u) => ['id' => $u->id, 'nome' => $u->nome_exibicao, 'detalhe' => $u->email]),
            'empresas' => Empresa::query()
                ->where(fn ($b) => $b->where('nome_fantasia', 'like', $like)->orWhere('razao_social', 'like', $like)->orWhere('cnpj', 'like', $like))
                ->orderBy('nome_fantasia')->limit(12)->get()
                ->map(fn ($e) => ['id' => $e->id, 'nome' => $e->nome, 'detalhe' => $e->cnpj]),
            'setores' => Setor::query()->with('empresa')
                ->when($request->filled('empresa_id'), fn ($b) => $b->where('empresa_id', $request->integer('empresa_id')))
                ->where('setor', 'like', $like)->orderBy('setor')->limit(12)->get()
                ->map(fn ($s) => ['id' => $s->id, 'nome' => $s->setor, 'detalhe' => $s->empresa?->nome]),
            default => abort(404),
        };

        return response()->json($itens->values());
    }
}
