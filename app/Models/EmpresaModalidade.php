<?php

namespace App\Models;

class EmpresaModalidade extends Model
{
    protected $table = 'empresas_modalidades';
    protected array $auditoria = ['created_by'];

    protected $casts = ['data_inicio' => 'date', 'data_termino' => 'date'];

    public function empresa()
    {
        return $this->belongsTo(Empresa::class);
    }

    public function modalidade()
    {
        return $this->belongsTo(Modalidade::class);
    }
}
