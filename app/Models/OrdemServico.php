<?php

namespace App\Models;

class OrdemServico extends Model
{
    protected $table = 'ordens_servico';
    protected $casts = ['data_entrega' => 'date'];

    public function setor()
    {
        return $this->belongsTo(OsSetor::class, 'os_setor_id');
    }

    public function solicitante()
    {
        return $this->belongsTo(Usuario::class, 'solicitante_id');
    }

    public function responsavel()
    {
        return $this->belongsTo(Usuario::class, 'responsavel_id');
    }

    public function andamentos()
    {
        return $this->hasMany(OsDescricao::class, 'os_id')->orderByDesc('created');
    }

    public function getStatusLabelAttribute(): string
    {
        return config('infoinova.os_status.'.$this->status, ucfirst($this->status));
    }
}
