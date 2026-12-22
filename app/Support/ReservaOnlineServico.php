<?php

namespace App\Support;

use App\Models\DataAgenda;
use App\Models\Espaco;
use App\Models\Reserva;
use App\Models\ReservaOnline;
use App\Models\ReservaOnlineItem;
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
    public static function escolherSala(Espaco $espaco, Collection $datas, ?int $ignorar = null, ?array $opcao = null): int
    {
        $ocupadaEm = null;
        $candidatas = collect($opcao ? [(int) $opcao['sala_id']] : $espaco->salas)
            ->reject(fn ($id) => \App\Models\Sala::estaIndisponivel((int) $id))->values()->all();
        if (! $candidatas) {
            throw ValidationException::withMessages([
                'datas.0.data' => ($opcao['nome'] ?? $espaco->nome).' está indisponível para reserva no momento.'.($espaco->aviso_indisponivel ? ' '.$espaco->aviso_indisponivel.'.' : ''),
            ]);
        }
        foreach ($candidatas as $salaId) {
            $livre = true;
            foreach ($datas as $i => $d) {
                if (! Disponibilidade::livre($salaId, $d['data'], $d['horario_inicio'], $d['horario_termino'], $ignorar, $d['periodo'] ?? null)) {
                    $livre = false;
                    $ocupadaEm ??= $i;
                    break;
                }
            }
            if ($livre) {
                return $salaId;
            }
        }
        $i = $ocupadaEm ?? 0;
        $d = $datas[$i];

        throw ValidationException::withMessages([
            "datas.$i.data" => $espaco->nome.' já está reservado em '.Formata::data($d['data']).' nesse horário. Escolha outro horário ou outra data.',
        ]);
    }

    /** Quantas horas/períodos o espaço cobra para as datas do pedido. */
    public static function unidadesPara(Espaco $espaco, Collection $datas, ?array $opcao = null, ?int $qtdFotos = null): float
    {
        $cobranca = $opcao['cobranca'] ?? $espaco->cobranca;
        if ($cobranca === 'foto') {
            return (float) max(1, (int) $qtdFotos);
        }

        return round($datas->sum(function ($d) use ($cobranca) {
            $ini = substr($d['horario_inicio'], 0, 5);
            $fim = substr($d['horario_termino'], 0, 5);
            if ($cobranca === 'hora') {
                return max(1, Carbon::parse($ini)->diffInMinutes(Carbon::parse($fim)) / 60);
            }
            if (! empty($d['periodo'])) {
                return self::UNIDADES_PERIODO[$d['periodo']] ?? 1;
            }
            // horário livre num espaço cobrado por período: conta os turnos que o horário ocupa
            $turnos = collect(['manha', 'tarde', 'noite'])
                ->filter(fn ($p) => $ini < config("infoinova.periodos.$p.fim") && config("infoinova.periodos.$p.inicio") < $fim)
                ->count();

            return max(1, $turnos);
        }), 2);
    }

    public static function valorUnitario(Espaco $espaco, ?array $opcao): float
    {
        return (float) ($opcao['valor'] ?? $espaco->valor);
    }

    /** Campos de um item (sala, opção, quantidade e valores) para o espaço e as datas. */
    public static function montarItem(Espaco $espaco, Collection $datas, ?string $chaveOpcao = null, ?int $qtdFotos = null, ?int $ignorar = null): array
    {
        $opcao = $espaco->opcao($chaveOpcao);
        if ($espaco->temOpcoes() && ! $opcao) {
            throw ValidationException::withMessages(['opcao' => 'Escolha uma das opções de '.$espaco->nome.'.']);
        }
        if (($opcao['cobranca'] ?? null) === 'foto') {
            // cliente: sempre o mínimo; equipe pode lançar mais, nunca menos
            $min = (int) config('infoinova.reserva_online.min_fotos', 10);
            if ($qtdFotos !== null && (int) $qtdFotos < $min) {
                throw ValidationException::withMessages(['qtd_fotos' => "O mínimo é de $min fotos."]);
            }
            $qtdFotos = max($min, (int) $qtdFotos);
        }
        $salaId = self::escolherSala($espaco, $datas, $ignorar, $opcao);
        $unidades = self::unidadesPara($espaco, $datas, $opcao, $qtdFotos);
        $unit = self::valorUnitario($espaco, $opcao);

        return [
            'espaco_id' => $espaco->id,
            'sala_id' => $salaId,
            'opcao' => $opcao['chave'] ?? null,
            'qtd_fotos' => ($opcao['cobranca'] ?? null) === 'foto' ? (int) $qtdFotos : null,
            'valor_unitario' => $unit,
            'unidades' => $unidades,
            'valor_total' => round($unidades * $unit, 2),
        ];
    }

    /**
     * Troca a opção de um item (ex.: FotoLab sem → com fotógrafo) sem refazer a reserva.
     * Cliente: só antes de enviar o comprovante. Equipe: enquanto não confirmada.
     */
    public static function alterarOpcao(ReservaOnline $ro, ReservaOnlineItem $item, string $chave, ?int $qtdFotos, bool $equipe = false): void
    {
        DB::transaction(function () use ($ro, $item, $chave, $qtdFotos, $equipe) {
            $ro = ReservaOnline::lockForUpdate()->findOrFail($ro->id);
            if ($item->reserva_online_id !== $ro->id || ! ($equipe ? $ro->ativa : $ro->editavel)) {
                throw ValidationException::withMessages(['opcao' => 'Não dá para mudar a opção desta reserva agora.']);
            }
            $espaco = $item->espaco;
            try {
                $campos = self::montarItem($espaco, self::datasDoPedido($ro), $chave, $qtdFotos, $ro->id);
            } catch (ValidationException $e) {
                throw ValidationException::withMessages(['opcao' => collect($e->errors())->flatten()->first()]);
            }
            $item->update($campos);
            $ro->recalcularTotal();
        });
    }

    /** As datas de um pedido no formato usado pelas regras. */
    public static function datasDoPedido(ReservaOnline $ro): Collection
    {
        return $ro->datas()->get()->map(fn ($d) => [
            'data' => $d->data->toDateString(),
            'periodo' => $d->periodo,
            'horario_inicio' => substr($d->horario_inicio, 0, 5),
            'horario_termino' => substr($d->horario_termino, 0, 5),
        ])->values();
    }

    /** Coloca mais um espaço no pedido, com as mesmas datas e horários. */
    public static function adicionarItem(ReservaOnline $ro, Espaco $espaco, ?string $chaveOpcao = null, ?int $qtdFotos = null): ReservaOnlineItem
    {
        return DB::transaction(function () use ($ro, $espaco, $chaveOpcao, $qtdFotos) {
            Espaco::whereKey($espaco->id)->lockForUpdate()->first();
            $ro = ReservaOnline::lockForUpdate()->findOrFail($ro->id);
            if (! $ro->editavel) {
                throw ValidationException::withMessages(['espaco' => 'Este pedido não aceita mais espaços: o comprovante já foi enviado ou a reserva foi encerrada.']);
            }
            if (! $espaco->podeReservar()) {
                throw ValidationException::withMessages(['espaco' => $espaco->nome.' não está disponível para reserva online.']);
            }
            $datas = self::datasDoPedido($ro);
            try {
                $campos = self::montarItem($espaco, $datas, $chaveOpcao, $qtdFotos);
            } catch (ValidationException $e) {
                throw ValidationException::withMessages(['espaco' => collect($e->errors())->flatten()->first()]);
            }
            $item = $ro->itens()->create($campos);
            $ro->recalcularTotal();

            return $item;
        });
    }

    public static function removerItem(ReservaOnline $ro, ReservaOnlineItem $item): void
    {
        if (! $ro->editavel || $item->reserva_online_id !== $ro->id) {
            throw ValidationException::withMessages(['espaco' => 'Não dá para remover espaços deste pedido agora.']);
        }
        if ($ro->itens()->count() <= 1) {
            throw ValidationException::withMessages(['espaco' => 'O pedido precisa ter ao menos um espaço. Para desistir de tudo, cancele a reserva.']);
        }
        $item->delete();
        $ro->recalcularTotal();
    }

    /**
     * Outros espaços que dá para somar ao pedido: disponibilidade e preço para as mesmas datas.
     * @return Collection<object{espaco: Espaco, livre: bool, motivo: ?string, valor: float, unidades: float}>
     */
    public static function sugestoes(ReservaOnline $ro): Collection
    {
        $datas = self::datasDoPedido($ro);
        $noPedido = $ro->itens->pluck('espaco_id')->all();

        return Espaco::visiveis()->get()->filter(fn ($e) => $e->podeReservar())->map(function (Espaco $e) use ($datas, $noPedido) {
            $livre = true;
            $motivo = null;
            $opcao = $e->opcao(null);
            try {
                self::escolherSala($e, $datas, null, $opcao);
            } catch (ValidationException) {
                $livre = false;
                $motivo = 'Ocupado nesse horário';
            }
            $unidades = self::unidadesPara($e, $datas, $opcao, 1);

            return (object) [
                'espaco' => $e,
                'livre' => $livre,
                'motivo' => $motivo,
                'ja_no_pedido' => in_array($e->id, $noPedido),
                'unidades' => $unidades,
                'valor' => round($unidades * self::valorUnitario($e, $opcao), 2),
                'opcao' => $opcao,
            ];
        })->sortBy(fn ($s) => [$s->ja_no_pedido ? 1 : 0, $s->livre ? 0 : 1, $s->espaco->ordem])->values();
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
            $livreEmAlguma = collect($espaco->salas)->contains(fn ($s) => Disponibilidade::livre($s, $data, $p['inicio'], $p['fim'], null, $k));
            $passou = Carbon::parse($data)->isToday() && $p['inicio'] <= now()->format('H:i');
            $periodos[$k] = $livreEmAlguma && ! $passou;
        }

        $diaTodo = $faixas === [[$cfg['abre'], $cfg['fecha']]];

        return ['ocupados' => $faixas, 'periodos' => $periodos, 'dia_todo' => $diaTodo];
    }

    /** Pagamento conferido: grava cada espaço na agenda oficial (reservas + datas) e marca o pedido como confirmado. */
    public static function confirmar(ReservaOnline $ro): Reserva
    {
        return DB::transaction(function () use ($ro) {
            $ro = ReservaOnline::lockForUpdate()->with(['datas', 'itens.espaco', 'usuario'])->findOrFail($ro->id);
            if (! $ro->ativa) {
                throw ValidationException::withMessages(['status' => 'Esta reserva não está mais aguardando confirmação.']);
            }
            foreach ($ro->itens as $item) {
                foreach ($ro->datas as $d) {
                    $ini = substr($d->horario_inicio, 0, 5);
                    $fim = substr($d->horario_termino, 0, 5);
                    if (\App\Models\Sala::estaIndisponivel((int) $item->sala_id)) {
                        throw ValidationException::withMessages(['status' => \App\Models\Sala::find($item->sala_id)->mensagemIndisponivel().' Reative a sala em Salas antes de confirmar.']);
                    }
                    if (! Disponibilidade::livre($item->sala_id, $d->data->toDateString(), $ini, $fim, $ro->id, $d->periodo)) {
                        throw ValidationException::withMessages(['status' => $item->espaco->nome.' foi ocupado na agenda em '.$d->data->format('d/m/Y')." ($ini–$fim). Ajuste a agenda antes de confirmar."]);
                    }
                }
            }

            $quem = Auth::user()?->nome ?? 'Sistema';
            $varios = $ro->itens->count() > 1;
            $primeira = null;
            foreach ($ro->itens as $item) {
                $reserva = Reserva::create([
                    'sala_id' => $item->sala_id,
                    'tematica' => $ro->tematica,
                    'usuario_id' => $ro->usuario_id,
                    'empresa_id' => $ro->empresa_id,
                    'contato_nome' => $ro->contato_nome,
                    'contato_telefone' => $ro->contato_telefone,
                    'cedido' => 'NÃO',
                    'st_uso_proprio' => 'NÃO',
                    'st_pagamento' => 'confirmado',
                    'valor_reserva' => Formata::paraBanco((float) $item->valor_unitario),
                    'valor_total' => Formata::paraBanco((float) $item->valor_total),
                    'qtd_participantes' => $ro->qtd_participantes,
                    'observacoes' => mb_substr(trim('Reserva online '.$ro->codigo.($varios ? ' (pedido com '.$ro->itens->count().' espaços)' : '').'.'
                        .($item->opcao_info ? ' '.$item->opcao_info['nome'].($item->qtd_fotos ? " ({$item->qtd_fotos} fotos)" : '').'.' : '')
                        .' '.$ro->observacoes), 0, 255),
                ]);
                foreach ($ro->datas as $d) {
                    DataAgenda::create([
                        'reserva_id' => $reserva->id,
                        'sala_id' => $item->sala_id,
                        'data' => $d->data->toDateString(),
                        'periodo' => $d->periodo,
                        'horario_inicio' => $d->periodo ? null : $d->horario_inicio,
                        'horario_termino' => $d->periodo ? null : $d->horario_termino,
                    ]);
                }
                $item->update(['reserva_id' => $reserva->id]);
                $primeira ??= $reserva;
            }
            $ro->update([
                'status' => 'confirmada',
                'confirmada_em' => now(),
                'confirmada_por' => $quem,
                'reserva_id' => $primeira->id,
                'expira_em' => null,
            ]);

            return $primeira;
        });
    }
}
