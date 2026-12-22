<?php

namespace App\Support;

use App\Models\DataAgenda;
use App\Models\ReservaOnline;
use App\Models\ReservaOnlineData;

/** Horários ocupados de uma sala num dia: agenda oficial + pré-reservas que ainda seguram a sala. */
class Disponibilidade
{
    /** @return array<int, array{0:string,1:string}> lista de [inicio, fim] em H:i */
    /** A sala e as que são o mesmo lugar físico (config salas_mesmo_local). */
    public static function mesmoLocal(int $salaId): array
    {
        foreach (config('infoinova.salas_mesmo_local', []) as $grupo) {
            if (in_array($salaId, $grupo)) {
                return array_values(array_unique(array_merge([$salaId], $grupo)));
            }
        }

        return [$salaId];
    }

    /** Faixa usada para bloquear o dia todo. */
    public const DIA_TODO = ['00:00', '23:59'];

    /** Reserva de "Dia inteiro" (ou que cobre todo o horário de funcionamento) trava a sala no dia inteiro. */
    public static function diaInteiro(?string $periodo, string $inicio, string $fim): bool
    {
        if ($periodo === 'todos') {
            return true;
        }
        $cfg = config('infoinova.reserva_online');

        return $inicio <= $cfg['abre'] && $fim >= $cfg['fecha'];
    }

    /** Faixa de horário para conferir conflito: o dia todo quando for "Dia inteiro". */
    public static function faixa(?string $periodo, string $inicio, string $fim): array
    {
        return self::diaInteiro($periodo, $inicio, $fim) ? self::DIA_TODO : [$inicio, $fim];
    }

    public static function ocupados(int $salaId, string $data, ?int $ignorarReservaOnline = null): array
    {
        if (\App\Models\Sala::estaIndisponivel($salaId)) {
            return [self::DIA_TODO];
        }
        $salas = self::mesmoLocal($salaId);
        $oficiais = DataAgenda::with('reserva')
            ->whereDate('data', $data)
            ->where(fn ($q) => $q->whereNull('st_cancelamento')->orWhere('st_cancelamento', '!=', 'SIM'))
            ->where(fn ($q) => $q->whereIn('sala_id', $salas)->orWhereHas('reserva', fn ($r) => $r->whereIn('sala_id', $salas)))
            ->get()
            ->map(fn ($d) => self::faixa($d->periodo, ...$d->intervalo()));

        // pré-reservas que ainda seguram a sala (qualquer espaço do pedido que use esta sala)
        $online = ReservaOnlineData::query()
            ->whereDate('data', $data)
            ->whereHas('reservaOnline', fn ($q) => $q->whereIn('status', ReservaOnline::ATIVOS)
                ->when($ignorarReservaOnline, fn ($q) => $q->where('id', '!=', $ignorarReservaOnline))
                ->whereHas('itens', fn ($i) => $i->whereIn('sala_id', $salas)))
            ->get()
            ->map(fn ($d) => self::faixa($d->periodo, substr($d->horario_inicio, 0, 5), substr($d->horario_termino, 0, 5)));

        return $oficiais->concat($online)->values()->all();
    }

    public static function livre(int $salaId, string $data, string $inicio, string $fim, ?int $ignorar = null, ?string $periodo = null): bool
    {
        if (\App\Models\Sala::estaIndisponivel($salaId)) {
            return false;
        }
        [$inicio, $fim] = self::faixa($periodo, $inicio, $fim);
        foreach (self::ocupados($salaId, $data, $ignorar) as [$i, $f]) {
            if ($inicio < $f && $i < $fim) {
                return false;
            }
        }

        return true;
    }
}
