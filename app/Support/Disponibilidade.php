<?php

namespace App\Support;

use App\Models\DataAgenda;
use App\Models\ReservaOnline;
use App\Models\ReservaOnlineData;

/** Horários ocupados de uma sala num dia: agenda oficial + pré-reservas que ainda seguram a sala. */
class Disponibilidade
{
    /** @return array<int, array{0:string,1:string}> lista de [inicio, fim] em H:i */
    public static function ocupados(int $salaId, string $data, ?int $ignorarReservaOnline = null): array
    {
        $oficiais = DataAgenda::with('reserva')
            ->whereDate('data', $data)
            ->where(fn ($q) => $q->whereNull('st_cancelamento')->orWhere('st_cancelamento', '!=', 'SIM'))
            ->where(fn ($q) => $q->where('sala_id', $salaId)->orWhereHas('reserva', fn ($r) => $r->where('sala_id', $salaId)))
            ->get()
            ->map(fn ($d) => $d->intervalo());

        // pré-reservas que ainda seguram a sala (qualquer espaço do pedido que use esta sala)
        $online = ReservaOnlineData::query()
            ->whereDate('data', $data)
            ->whereHas('reservaOnline', fn ($q) => $q->whereIn('status', ReservaOnline::ATIVOS)
                ->when($ignorarReservaOnline, fn ($q) => $q->where('id', '!=', $ignorarReservaOnline))
                ->whereHas('itens', fn ($i) => $i->where('sala_id', $salaId)))
            ->get()
            ->map(fn ($d) => [substr($d->horario_inicio, 0, 5), substr($d->horario_termino, 0, 5)]);

        return $oficiais->concat($online)->values()->all();
    }

    public static function livre(int $salaId, string $data, string $inicio, string $fim, ?int $ignorar = null): bool
    {
        foreach (self::ocupados($salaId, $data, $ignorar) as [$i, $f]) {
            if ($inicio < $f && $i < $fim) {
                return false;
            }
        }

        return true;
    }
}
