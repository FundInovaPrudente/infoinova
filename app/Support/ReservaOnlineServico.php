<?php

namespace App\Support;

use App\Models\DataAgenda;
use App\Models\Espaco;
use App\Models\Reserva;
use App\Models\ReservaOnline;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Regras da reserva online: horários, preço, escolha de sala e confirmação na agenda oficial. */
class ReservaOnlineServico
{
    public const UNIDADES_PERIODO = ['manha' => 1, 'tarde' => 1, 'noite' => 1, 'manha+tarde' => 2, 'todos' => 3];

    /**
     * Normaliza as linhas do formulário em [data, periodo, inicio, fim, unidades].
     * Lança erro de validação apontando a linha com problema.
     */
    public static function normalizarDatas(Espaco $espaco, array $linhas): Collection
    {
        $cfg = config('infoinova.reserva_online');
        $erros = [];
        $datas = collect($linhas)->values()->map(function ($l, $i) use ($espaco, $cfg, &$erros) {
            $data = $l['data'] ?? null;
            if (! $data || ! strtotime($data)) {
                $erros["datas.$i.data"] = 'Informe a data.';

                return null;
            }
            $dia = Carbon::parse($data)->startOfDay();
            if ($dia->lt(today())) {
                $erros["datas.$i.data"] = 'Escolha uma data a partir de hoje.';

                return null;
            }

            if ($espaco->cobranca === 'periodo') {
                $periodo = $l['periodo'] ?? '';
                $p = config("infoinova.periodos.$periodo");
                if (! $p) {
                    $erros["datas.$i.periodo"] = 'Escolha o período.';

                    return null;
                }
                [$inicio, $fim, $unid] = [$p['inicio'], $p['fim'], self::UNIDADES_PERIODO[$periodo]];
            } else {
                $periodo = null;
                $inicio = substr($l['horario_inicio'] ?? '', 0, 5);
                $fim = substr($l['horario_termino'] ?? '', 0, 5);
                if (! preg_match('/^\d\d:\d\d$/', $inicio) || ! preg_match('/^\d\d:\d\d$/', $fim)) {
                    $erros["datas.$i.horario_inicio"] = 'Informe o horário de início e de término.';

                    return null;
                }
                if ($inicio < $cfg['abre'] || $fim > $cfg['fecha'] || $fim <= $inicio) {
                    $erros["datas.$i.horario_inicio"] = "Escolha um horário entre {$cfg['abre']} e {$cfg['fecha']}, com término depois do início.";

                    return null;
                }
                $minutos = Carbon::parse($inicio)->diffInMinutes(Carbon::parse($fim));
                if ($minutos < 60) {
                    $erros["datas.$i.horario_inicio"] = 'A reserva mínima é de 1 hora.';

                    return null;
                }
                $unid = round($minutos / 60, 2);
            }
            if ($dia->isToday() && $inicio <= now()->format('H:i')) {
                $erros["datas.$i.data"] = 'Esse horário de hoje já passou.';

                return null;
            }

            return ['data' => $dia->toDateString(), 'periodo' => $periodo, 'horario_inicio' => $inicio, 'horario_termino' => $fim, 'unidades' => $unid];
        });

        if ($datas->filter()->isEmpty() && ! $erros) {
            $erros['datas'] = 'Adicione pelo menos uma data.';
        }
        $repetidas = $datas->filter()->groupBy('data')->filter(fn ($g) => $g->count() > 1);
        foreach ($repetidas as $dia => $g) {
            // mesmo dia mais de uma vez: só aceita se os horários não se sobrepõem
            $ordenado = $g->sortBy('horario_inicio')->values();
            for ($k = 1; $k < $ordenado->count(); $k++) {
                if ($ordenado[$k]['horario_inicio'] < $ordenado[$k - 1]['horario_termino']) {
                    $erros['datas'] = 'Há horários repetidos ou sobrepostos no dia '.Formata::data($dia).'.';
                }
            }
        }
        if ($erros) {
            throw ValidationException::withMessages($erros);
        }

        return $datas;
    }

    /** Primeira sala do espaço livre em todas as datas, ou erro dizendo qual data está ocupada. */
    public static function escolherSala(Espaco $espaco, Collection $datas, ?int $ignorar = null): int
    {
        $ocupadaEm = null;
        foreach ($espaco->salas as $salaId) {
            $livre = true;
            foreach ($datas as $i => $d) {
                if (! Disponibilidade::livre($salaId, $d['data'], $d['horario_inicio'], $d['horario_termino'], $ignorar)) {
                    $livre = false;
                    $ocupadaEm ??= $i;
                    break;
                }
            }
            if ($livre) {
                return $salaId;
            }
        }
        $d = $datas[$ocupadaEm ?? 0];

        throw ValidationException::withMessages([
            "datas.$ocupadaEm.data" => 'Já está reservado em '.Formata::data($d['data']).' nesse horário. Escolha outro horário ou outra data.',
        ]);
    }

    /** Para o calendário do formulário: períodos livres e faixas ocupadas (quando todas as salas do espaço estão ocupadas). */
    public static function agendaDoDia(Espaco $espaco, string $data): array
    {
        $cfg = config('infoinova.reserva_online');
        $ocupadosPorSala = collect($espaco->salas)->map(fn ($s) => Disponibilidade::ocupados($s, $data));
        $todasOcupadas = function (string $ini, string $fim) use ($ocupadosPorSala) {
            return $ocupadosPorSala->every(fn ($lista) => collect($lista)->contains(fn ($o) => $ini < $o[1] && $o[0] < $fim));
        };

        $faixas = [];
        $t = Carbon::parse($data.' '.$cfg['abre']);
        $fecha = Carbon::parse($data.' '.$cfg['fecha']);
        while ($t->lt($fecha)) {
            $ini = $t->format('H:i');
            $fim = $t->copy()->addMinutes(30)->format('H:i');
            if ($todasOcupadas($ini, $fim)) {
                if ($faixas && end($faixas)[1] === $ini) {
                    $faixas[count($faixas) - 1][1] = $fim;
                } else {
                    $faixas[] = [$ini, $fim];
                }
            }
            $t->addMinutes(30);
        }

        $periodos = [];
        foreach (config('infoinova.periodos') as $k => $p) {
            $livreEmAlguma = collect($espaco->salas)->contains(fn ($s) => Disponibilidade::livre($s, $data, $p['inicio'], $p['fim']));
            $passou = Carbon::parse($data)->isToday() && $p['inicio'] <= now()->format('H:i');
            $periodos[$k] = $livreEmAlguma && ! $passou;
        }

        return ['ocupados' => $faixas, 'periodos' => $periodos];
    }

    /** Pagamento conferido: grava na agenda oficial (tabelas reservas + datas) e marca como confirmada. */
    public static function confirmar(ReservaOnline $ro): Reserva
    {
        return DB::transaction(function () use ($ro) {
            $ro = ReservaOnline::lockForUpdate()->with(['datas', 'espaco', 'usuario'])->findOrFail($ro->id);
            if (! $ro->ativa) {
                throw ValidationException::withMessages(['status' => 'Esta reserva não está mais aguardando confirmação.']);
            }
            foreach ($ro->datas as $d) {
                $ini = substr($d->horario_inicio, 0, 5);
                $fim = substr($d->horario_termino, 0, 5);
                if (! Disponibilidade::livre($ro->sala_id, $d->data->toDateString(), $ini, $fim, $ro->id)) {
                    throw ValidationException::withMessages(['status' => 'A sala foi ocupada na agenda em '.$d->data->format('d/m/Y')." ($ini–$fim). Ajuste a agenda antes de confirmar."]);
                }
            }

            $quem = Auth::user()?->nome ?? 'Sistema';
            $reserva = Reserva::create([
                'sala_id' => $ro->sala_id,
                'tematica' => $ro->tematica,
                'usuario_id' => $ro->usuario_id,
                'empresa_id' => $ro->empresa_id,
                'contato_nome' => $ro->contato_nome,
                'contato_telefone' => $ro->contato_telefone,
                'cedido' => 'NÃO',
                'st_uso_proprio' => 'NÃO',
                'st_pagamento' => 'confirmado',
                'valor_reserva' => Formata::paraBanco((float) $ro->valor_unitario),
                'valor_total' => Formata::paraBanco((float) $ro->valor_total),
                'qtd_participantes' => $ro->qtd_participantes,
                'observacoes' => mb_substr(trim('Reserva online '.$ro->codigo.'. '.$ro->observacoes), 0, 255),
            ]);
            foreach ($ro->datas as $d) {
                DataAgenda::create([
                    'reserva_id' => $reserva->id,
                    'sala_id' => $ro->sala_id,
                    'data' => $d->data->toDateString(),
                    'periodo' => $d->periodo,
                    'horario_inicio' => $d->periodo ? null : $d->horario_inicio,
                    'horario_termino' => $d->periodo ? null : $d->horario_termino,
                ]);
            }
            $ro->update([
                'status' => 'confirmada',
                'confirmada_em' => now(),
                'confirmada_por' => $quem,
                'reserva_id' => $reserva->id,
                'expira_em' => null,
            ]);

            return $reserva;
        });
    }
}
