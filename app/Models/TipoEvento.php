<?php

namespace App\Models;

class TipoEvento extends Cadastro
{
    protected $table = 'tipo_eventos';

    public const CAMPO = 'categoria';

    public function eventos()
    {
        return $this->hasMany(Evento::class);
    }
}
