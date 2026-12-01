<?php

namespace App\Models;

class Sala extends Model
{
    protected $table = 'salas';

    protected $casts = [
        'cadeira_apoio' => 'boolean',
        'climatizacao' => 'boolean',
        'frigobar' => 'boolean',
        'projetor' => 'boolean',
        'st_disponibilidade' => 'boolean',
    ];

    public function datas()
    {
        return $this->hasMany(DataAgenda::class);
    }

    public function getPrecoAttribute(): ?string
    {
        if ($this->valor_hora) {
            return 'R$ '.$this->valor_hora.' / hora';
        }
        if ($this->valor_periodo) {
            return 'R$ '.$this->valor_periodo.' / período';
        }

        return null;
    }

    public function recursos(): array
    {
        return array_filter([
            $this->climatizacao ? 'Climatizada' : null,
            $this->projetor ? 'Projetor' : null,
            $this->frigobar ? 'Frigobar' : null,
            $this->cadeira_apoio ? 'Cadeira de apoio' : null,
            $this->qtd_computadores ? $this->qtd_computadores.' computadores' : null,
            $this->qtd_caixa_som ? $this->qtd_caixa_som.' caixas de som' : null,
        ]);
    }
}
