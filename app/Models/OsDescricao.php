<?php

namespace App\Models;

class OsDescricao extends Model
{
    const UPDATED_AT = null;

    protected $table = 'os_descricoes';
    protected array $auditoria = ['created_by'];

    public function responsavel()
    {
        return $this->belongsTo(Usuario::class, 'responsavel_id');
    }
}
