<?php

namespace App\Models;

use App\Support\Arquivo;

class Reserva extends Model
{
    protected $table = 'reservas';

    public function sala()
    {
        return $this->belongsTo(Sala::class);
    }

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

    public function evento()
    {
        return $this->belongsTo(Evento::class);
    }

    public function getResponsavelAttribute(): ?string
    {
        if ($this->setor) {
            return $this->setor->setor;
        }
        if ($this->empresa) {
            return $this->empresa->nome;
        }

        return $this->usuario?->nome_exibicao ?? $this->contato_nome;
    }

    public function getTituloAttribute(): string
    {
        return $this->tematica ?: ($this->evento?->titulo ?: 'Reserva #'.$this->id);
    }

    public function getAnexoUrlAttribute(): ?string
    {
        return Arquivo::url('anexos', $this->anexo);
    }
}
