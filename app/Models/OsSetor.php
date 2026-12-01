<?php

namespace App\Models;

class OsSetor extends Model
{
    protected $table = 'os_setores';
    protected array $auditoria = ['modified_by'];

    public const CAMPO = 'setor';

    public function responsaveis()
    {
        return $this->belongsToMany(Usuario::class, 'os_setores_usuarios', 'os_setor_id', 'usuario_id');
    }
}
