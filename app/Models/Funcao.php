<?php

namespace App\Models;

class Funcao extends Cadastro
{
    protected $table = 'funcoes';

    public const CAMPO = 'titulo';

    public function usuarios()
    {
        return $this->hasMany(Usuario::class, 'funcao_id');
    }
}
