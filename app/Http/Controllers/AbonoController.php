<?php

namespace App\Http\Controllers;

use App\Models\Afastamento;
use App\Models\Usuario;
use Illuminate\Http\Request;

class AbonoController extends Controller
{
    public function index(Request $request)
    {
        $ano = $request->integer('ano') ?: now()->year;
        $tipo = config('infoinova.tipo_abono_id');

        $abonos = Afastamento::where('tipo_afastamento_id', $tipo)
            ->whereYear('data_inicio', $ano)->orderBy('data_inicio')->get()
            ->groupBy('usuario_id');

        $todos = $request->boolean('todos');
        $colaboradores = Usuario::query()
            ->when($todos, fn ($q) => $q->where(fn ($q) => $q->colaboradores()->where('st_ativo', 1))->orWhereIn('id', $abonos->keys()),
                fn ($q) => $q->whereIn('id', $abonos->keys()))
            ->orderBy('nome')->get()
            ->map(fn ($u) => (object) ['usuario' => $u, 'abonos' => $abonos->get($u->id, collect())])
            ->sortByDesc(fn ($l) => $l->abonos->count())->values();

        $anos = range(now()->year + 1, 2023);

        return view('abonos.index', compact('ano', 'anos', 'colaboradores', 'abonos', 'todos'));
    }
}
