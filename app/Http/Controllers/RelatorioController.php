<?php

namespace App\Http\Controllers;

use App\Models\Afastamento;
use App\Models\DataAgenda;
use App\Models\Evento;
use App\Models\Reserva;
use App\Models\Sala;
use App\Models\TipoAfastamento;
use App\Models\TipoEvento;
use App\Support\Formata;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class RelatorioController extends Controller
{
    public function index()
    {
        return view('relatorios.index');
    }

    public function reservas(Request $request)
    {
        [$de, $ate] = $this->periodo($request);

        $datas = DataAgenda::query()->whereNotNull('reserva_id')
            ->whereBetween('data', [$de->toDateString(), $ate->toDateString()])
            ->where(fn ($q) => $q->whereNull('st_cancelamento')->orWhere('st_cancelamento', '!=', 'SIM'))
            ->when($request->filled('sala'), fn ($q) => $q->where('sala_id', $request->integer('sala')))
            ->get(['id', 'reserva_id', 'sala_id', 'data']);

        $reservas = Reserva::with(['sala', 'empresa', 'usuario', 'setor'])
            ->whereIn('id', $datas->pluck('reserva_id')->unique())
            ->when($request->filled('pagamento'), fn ($q) => $q->where('st_pagamento', $request->pagamento))
            ->get()
            ->each(fn ($r) => $r->datas_periodo = $datas->where('reserva_id', $r->id)->count())
            ->sortBy(fn ($r) => $datas->where('reserva_id', $r->id)->min('data'))->values();

        $ids = $reservas->pluck('id')->flip();
        $datas = $datas->filter(fn ($d) => $ids->has($d->reserva_id));

        $totais = [
            'reservas' => $reservas->count(),
            'datas' => $datas->count(),
            'confirmado' => $reservas->where('st_pagamento', 'confirmado')->sum(fn ($r) => Formata::numero($r->valor_total)),
            'pendente' => $reservas->where('st_pagamento', 'pendente')->sum(fn ($r) => Formata::numero($r->valor_total)),
            'isentas' => $reservas->where('st_pagamento', 'isento')->count(),
        ];
        $salas = Sala::orderBy('nome')->get();
        $porSala = $salas->map(fn ($s) => (object) ['sala' => $s, 'datas' => $datas->where('sala_id', $s->id)->count()])
            ->filter(fn ($l) => $l->datas > 0)->sortByDesc('datas')->values();

        if ($request->query('formato') === 'csv') {
            return $this->csv('reservas', ['Reserva', 'Temática', 'Sala', 'Responsável', 'Datas no período', 'Pagamento', 'Total'],
                $reservas->map(fn ($r) => [$r->id, $r->titulo, $r->sala?->nome, $r->responsavel, $r->datas_periodo, $r->st_pagamento, $r->valor_total]));
        }

        return view('relatorios.reservas', compact('de', 'ate', 'reservas', 'totais', 'porSala', 'salas'));
    }

    public function afastamentos(Request $request)
    {
        [$de, $ate] = $this->periodo($request);

        $registros = Afastamento::with(['usuario', 'tipo'])
            ->where('data_inicio', '<=', $ate->toDateString())
            ->where(fn ($q) => $q->where('data_termino', '>=', $de->toDateString())
                ->orWhere(fn ($q) => $q->whereNull('data_termino')->where('data_inicio', '>=', $de->toDateString())))
            ->when($request->filled('tipo'), fn ($q) => $q->where('tipo_afastamento_id', $request->integer('tipo')))
            ->orderBy('data_inicio')->get();

        // dias dentro do período pedido
        $registros->each(function ($a) use ($de, $ate) {
            $ini = $a->data_inicio->max($de);
            $fim = ($a->data_termino ?? $a->data_inicio)->min($ate);
            $a->dias_periodo = $a->horas && $a->horas !== '00:00:00' ? 0 : max(0, (int) $ini->diffInDays($fim) + 1);
        });

        $porTipo = $registros->groupBy('tipo_afastamento_id')->map(fn ($g) => (object) [
            'tipo' => $g->first()->tipo?->categoria, 'qtd' => $g->count(), 'dias' => $g->sum('dias_periodo'),
        ])->sortByDesc('qtd')->values();
        $porPessoa = $registros->groupBy('usuario_id')->map(fn ($g) => (object) [
            'usuario' => $g->first()->usuario, 'qtd' => $g->count(), 'dias' => $g->sum('dias_periodo'),
        ])->sortByDesc('dias')->values();

        if ($request->query('formato') === 'csv') {
            return $this->csv('afastamentos', ['Colaborador', 'Tipo', 'Início', 'Término', 'Dias no período', 'Horas'],
                $registros->map(fn ($a) => [$a->usuario?->nome, $a->tipo?->categoria, $a->data_inicio->format('d/m/Y'), Formata::data($a->data_termino), $a->dias_periodo, $a->horas]));
        }

        $tipos = TipoAfastamento::orderBy('categoria')->pluck('categoria', 'id');

        return view('relatorios.afastamentos', compact('de', 'ate', 'registros', 'porTipo', 'porPessoa', 'tipos'));
    }

    public function eventos(Request $request)
    {
        [$de, $ate] = $this->periodo($request);

        $eventos = Evento::with(['tipo', 'empresa', 'setor', 'usuario'])
            ->where('data_horario_inicio', '<=', $ate->copy()->endOfDay())
            ->where('data_horario_termino', '>=', $de)
            ->when($request->filled('tipo'), fn ($q) => $q->where('tipo_evento_id', $request->integer('tipo')))
            ->orderBy('data_horario_inicio')->get();

        $porTipo = $eventos->groupBy('tipo_evento_id')->map(fn ($g) => (object) [
            'tipo' => $g->first()->tipo?->categoria ?? 'Sem tipo', 'qtd' => $g->count(),
            'inscritos' => $g->sum('qtd_inscritos'), 'participantes' => $g->sum('qtd_participantes'),
        ])->sortByDesc('qtd')->values();

        if ($request->query('formato') === 'csv') {
            return $this->csv('eventos', ['Evento', 'Tipo', 'Início', 'Término', 'Organização', 'Inscritos', 'Participantes'],
                $eventos->map(fn ($e) => [$e->titulo, $e->tipo?->categoria, $e->data_horario_inicio->format('d/m/Y H:i'), $e->data_horario_termino->format('d/m/Y H:i'), $e->organizador, $e->qtd_inscritos, $e->qtd_participantes]));
        }

        $tipos = TipoEvento::orderBy('categoria')->pluck('categoria', 'id');

        return view('relatorios.eventos', compact('de', 'ate', 'eventos', 'porTipo', 'tipos'));
    }

    private function periodo(Request $request): array
    {
        try {
            $de = $request->filled('de') ? Carbon::parse($request->de)->startOfDay() : today()->startOfMonth();
            $ate = $request->filled('ate') ? Carbon::parse($request->ate)->startOfDay() : today()->endOfMonth()->startOfDay();
        } catch (\Throwable) {
            [$de, $ate] = [today()->startOfMonth(), today()->endOfMonth()->startOfDay()];
        }

        return $ate->lt($de) ? [$ate, $de] : [$de, $ate];
    }

    private function csv(string $nome, array $cabecalho, $linhas)
    {
        return response()->streamDownload(function () use ($cabecalho, $linhas) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM para o Excel abrir com acentos
            fputcsv($out, $cabecalho, ';');
            foreach ($linhas as $l) {
                fputcsv($out, $l, ';');
            }
            fclose($out);
        }, $nome.'-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
