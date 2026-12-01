<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model as Eloquent;

class ReservaOnlineData extends Eloquent
{
    protected $table = 'reservas_online_datas';
    public $timestamps = false;
    protected $guarded = ['id'];
    protected $casts = ['data' => 'date'];

    // coluna DATE: grava só a data (sem hora), como o sistema antigo
    protected $dateFormat = 'Y-m-d';

    public function reservaOnline()
    {
        return $this->belongsTo(ReservaOnline::class);
    }

    public function getHorarioAttribute(): string
    {
        return str_replace(':', 'h', substr($this->horario_inicio, 0, 5)).' – '.str_replace(':', 'h', substr($this->horario_termino, 0, 5));
    }

    public function getPeriodoLabelAttribute(): ?string
    {
        return config('infoinova.periodos.'.$this->periodo.'.label');
    }
}
