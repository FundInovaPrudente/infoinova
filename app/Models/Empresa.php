<?php

namespace App\Models;

class Empresa extends Model
{
    protected $table = 'empresas';

    public function usuarios()
    {
        return $this->hasMany(Usuario::class);
    }

    public function setores()
    {
        return $this->hasMany(Setor::class)->orderBy('setor');
    }

    public function contratos()
    {
        return $this->hasMany(EmpresaModalidade::class)->orderByDesc('data_inicio');
    }

    public function reservas()
    {
        return $this->hasMany(Reserva::class);
    }

    public function getNomeAttribute(): string
    {
        return $this->nome_fantasia ?: ($this->razao_social ?: 'Empresa #'.$this->id);
    }
}
