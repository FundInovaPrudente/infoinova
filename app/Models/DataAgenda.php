<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model as Eloquent;

/** Tabela `datas`: cada dia/horário de uma reserva ou visita. */
class DataAgenda extends Eloquent
{
    protected $table = 'datas';
    public $timestamps = false;
    protected $guarded = ['id'];
    protected $casts = ['data' => 'date'];

    // coluna DATE: grava só a data (sem hora), como o sistema antigo
    protected $dateFormat = 'Y-m-d';

    public function reserva()
    {
        return $this->belongsTo(Reserva::class);
    }

    public function visita()
    {
        return $this->belongsTo(Visita::class);
    }

    public function sala()
    {
        return $this->belongsTo(Sala::class);
    }

    public function getCanceladaAttribute(): bool
    {
        return $this->st_cancelamento === 'SIM';
    }

    /** [inicio, fim] no formato H:i */
    public function intervalo(): array
    {
        if ($this->horario_inicio) {
            return [substr($this->horario_inicio, 0, 5), substr($this->horario_termino ?: $this->horario_inicio, 0, 5)];
        }
        $p = config('infoinova.periodos.'.$this->periodo);

        return $p ? [$p['inicio'], $p['fim']] : ['00:00', '23:59'];
    }

    public function getHorarioAttribute(): string
    {
        [$i, $f] = $this->intervalo();

        return str_replace(':', 'h', $i).' – '.str_replace(':', 'h', $f);
    }

    public function getPeriodoLabelAttribute(): ?string
    {
        return config('infoinova.periodos.'.$this->periodo.'.label');
    }

    /** Turnos (manha/tarde/noite) que o horário ocupa — usado no mapa de salas. */
    public function turnos(): array
    {
        [$i, $f] = $this->intervalo();
        $t = [];
        if ($i < '12:30') $t[] = 'manha';
        if ($i < '18:30' && $f > '12:30') $t[] = 'tarde';
        if ($f > '18:30') $t[] = 'noite';

        return $t ?: ['manha'];
    }
}
