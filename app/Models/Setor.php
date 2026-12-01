<?php

namespace App\Models;

class Setor extends Model
{
    // `created` é DATE nesta tabela; é preenchido manualmente.
    const CREATED_AT = null;

    protected $table = 'setores';

    public function empresa()
    {
        return $this->belongsTo(Empresa::class);
    }
}
