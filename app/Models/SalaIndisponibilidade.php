<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model as Eloquent;

/** Motivo/previsão de uma sala desabilitada para reserva. */
class SalaIndisponibilidade extends Eloquent
{
    protected $table = 'salas_indisponibilidade';
    protected $guarded = ['id'];
    const UPDATED_AT = null;

    protected $casts = ['previsao' => 'date'];
}
