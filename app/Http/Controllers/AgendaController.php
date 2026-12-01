<?php

namespace App\Http\Controllers;

use App\Models\Sala;
use App\Support\Agenda;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AgendaController extends Controller
{
    public function index(Request $request)
    {
        try {
            $dia = $request->filled('data') ? Carbon::parse($request->data)->startOfDay() : today();
        } catch (\Throwable) {
            $dia = today();
        }
        $visao = $request->query('visao') === 'semana' ? 'semana' : 'dia';
        $salaId = $request->integer('sala') ?: null;
        $salas = Sala::orderBy('nome')->get();

        if ($visao === 'semana') {
            $inicio = $dia->copy()->startOfWeek();
            $fim = $dia->copy()->endOfWeek();
            $itens = Agenda::periodo($inicio, $fim, $salaId)->groupBy('data');
            $dias = collect(range(0, 6))->map(fn ($i) => $inicio->copy()->addDays($i));

            return view('agenda.semana', compact('dia', 'visao', 'salas', 'salaId', 'itens', 'dias', 'inicio', 'fim'));
        }

        $itens = Agenda::doDia($dia, $salaId);
        $porSala = [];
        foreach ($itens as $item) {
            foreach ($item->turnos as $turno) {
                $porSala[$item->sala_id ?? 0][$turno][] = $item;
            }
        }
        $linhas = $salas->filter(fn ($s) => $s->st_disponibilidade || isset($porSala[$s->id]))
            ->when($salaId, fn ($c) => $c->where('id', $salaId));
        $semSala = $porSala[0] ?? [];

        return view('agenda.dia', compact('dia', 'visao', 'salas', 'salaId', 'porSala', 'linhas', 'semSala', 'itens'));
    }
}
