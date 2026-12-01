<?php

namespace App\Http\Controllers;

use App\Models\Afastamento;
use App\Models\DataAgenda;
use App\Models\Evento;
use App\Models\OrdemServico;
use App\Models\Reserva;
use App\Support\Agenda;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class InicioController extends Controller
{
    public function index(Request $request)
    {
        $usuario = $request->user();
        if (! $usuario->pode('inicio')) {
            return redirect()->route('reservar.catalogo');
        }
        $dia = $this->dia($request);

        $agenda = Agenda::doDia($dia);

        $afastados = collect();
        $abonosNoAno = collect();
        if ($usuario->pode('afastamentos')) {
            $afastados = Afastamento::with(['usuario', 'tipo'])->noDia($dia)->get()
                ->sortBy(fn ($a) => $a->usuario?->nome)->values();
            $abonosNoAno = Afastamento::where('tipo_afastamento_id', config('infoinova.tipo_abono_id'))
                ->whereYear('data_inicio', $dia->year)
                ->whereIn('usuario_id', $afastados->pluck('usuario_id'))
                ->selectRaw('usuario_id, count(*) as total')->groupBy('usuario_id')
                ->pluck('total', 'usuario_id');
        }

        $semana = [$dia->copy()->startOfWeek(), $dia->copy()->endOfWeek()];
        $numeros = [
            'reservas' => $agenda->where('tipo', 'reserva')->where('cancelada', false)->count(),
            'salas' => $agenda->where('cancelada', false)->pluck('sala_id')->filter()->unique()->count(),
            'eventos' => Evento::where('data_horario_inicio', '<=', $semana[1])->where('data_horario_termino', '>=', $semana[0])->count(),
            'pendentes' => Reserva::where('st_pagamento', 'pendente')
                ->whereHas('datas', fn ($q) => $q->where('data', '>=', $dia->toDateString()))->count(),
            'online' => $usuario->pode('reservas_online') ? \App\Models\ReservaOnline::where('status', 'em_analise')->count() : null,
            'os' => $usuario->pode('os') ? OrdemServico::whereIn('status', ['aguardando', 'em_andamento'])->count() : null,
        ];

        return view('inicio', compact('dia', 'agenda', 'afastados', 'abonosNoAno', 'numeros'));
    }

    private function dia(Request $request): Carbon
    {
        try {
            return $request->filled('data') ? Carbon::parse($request->data)->startOfDay() : today();
        } catch (\Throwable) {
            return today();
        }
    }
}
