<?php

namespace App\Models;

class TipoAfastamento extends Cadastro
{
    protected $table = 'tipo_afastamentos';

    public const CAMPO = 'categoria';

    public function afastamentos()
    {
        return $this->hasMany(Afastamento::class);
    }
}
