<?php

namespace App\Models;

use App\Support\Arquivo;

class Evento extends Model
{
    protected $table = 'eventos';
    protected array $auditoria = ['modified_by'];

    protected $casts = [
        'data_horario_inicio' => 'datetime',
        'data_horario_termino' => 'datetime',
        'st_ativo' => 'boolean',
    ];

    public function tipo()
    {
        return $this->belongsTo(TipoEvento::class, 'tipo_evento_id');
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

    public function reservas()
    {
        return $this->hasMany(Reserva::class);
    }

    public function getOrganizadorAttribute(): ?string
    {
        return $this->setor?->setor ?? $this->empresa?->nome ?? $this->usuario?->nome_exibicao;
    }

    public function getImagemUrlAttribute(): ?string
    {
        return Arquivo::url('eventos', $this->imagem);
    }
}
