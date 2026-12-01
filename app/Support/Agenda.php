<?php

namespace App\Support;

use App\Models\DataAgenda;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Monta os itens de agenda (reservas e visitas) a partir da tabela `datas`. */
class Agenda
{
    public static function doDia(Carbon $dia, ?int $salaId = null): Collection
    {
        return self::periodo($dia, $dia, $salaId);
    }

    public static function periodo(Carbon $de, Carbon $ate, ?int $salaId = null): Collection
    {
        return DataAgenda::query()
            ->with(['sala', 'reserva.sala', 'reserva.empresa', 'reserva.usuario', 'reserva.setor', 'reserva.evento', 'visita.empresa', 'visita.setor', 'visita.usuario'])
            ->whereBetween('data', [$de->toDateString(), $ate->toDateString()])
            ->when($salaId, fn ($q) => $q->where(fn ($q) => $q->where('sala_id', $salaId)->orWhereHas('reserva', fn ($r) => $r->where('sala_id', $salaId))))
            ->get()
            ->map(fn (DataAgenda $d) => self::item($d))
            ->filter()
            ->sortBy(fn ($i) => $i->data.' '.$i->inicio.' '.$i->titulo)
            ->values();
    }

    public static function item(DataAgenda $d): ?object
    {
        [$inicio, $fim] = $d->intervalo();

        if ($d->reserva) {
            $r = $d->reserva;
            $sala = $d->sala ?? $r->sala;

            return (object) [
                'tipo' => 'reserva',
                'id' => $r->id,
                'data_id' => $d->id,
                'data' => $d->data->toDateString(),
                'inicio' => $inicio,
                'fim' => $fim,
                'turnos' => $d->turnos(),
                'titulo' => $r->titulo,
                'responsavel' => $r->responsavel,
                'sala' => $sala?->nome,
                'sala_id' => $sala?->id,
                'cancelada' => $d->cancelada,
                'pagamento' => $r->st_pagamento,
                'url' => route('reservas.show', $r),
            ];
        }

        if ($d->visita) {
            $v = $d->visita;

            return (object) [
                'tipo' => 'visita',
                'id' => $v->id,
                'data_id' => $d->id,
                'data' => $d->data->toDateString(),
                'inicio' => $inicio,
                'fim' => $fim,
                'turnos' => $d->turnos(),
                'titulo' => $v->titulo,
                'responsavel' => $v->responsavel,
                'sala' => $d->sala?->nome,
                'sala_id' => $d->sala_id,
                'cancelada' => $d->cancelada,
                'pagamento' => null,
                'url' => route('visitas.show', $v),
            ];
        }

        return null;
    }
}
