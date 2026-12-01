<?php

namespace App\Models;

class Visita extends Model
{
    protected $table = 'visitas';
    protected array $auditoria = ['modified_by'];

    public function datas()
    {
        return $this->hasMany(DataAgenda::class)->orderBy('data')->orderBy('horario_inicio');
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class);
    }

    public function empresa()
    {
        return $this->belongsTo(Empresa::class);
    }

    public function setor()
    {
        return $this->belongsTo(Setor::class);
    }

    public function getResponsavelAttribute(): ?string
    {
        return $this->setor?->setor ?? $this->empresa?->nome ?? $this->usuario?->nome_exibicao;
    }
}
