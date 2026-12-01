<?php

namespace App\Models;

use App\Support\Formata;
use Illuminate\Database\Eloquent\Model as Eloquent;
use Illuminate\Support\Facades\Storage;

/** Espaço do catálogo de reserva online (pode reunir várias salas, ex.: 3 salas de reunião). */
class Espaco extends Eloquent
{
    protected $table = 'espacos';
    protected $guarded = ['id'];

    protected $casts = [
        'salas' => 'array',
        'fotos' => 'array',
        'reserva_online' => 'boolean',
        'ativo' => 'boolean',
        'valor' => 'decimal:2',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopeVisiveis($q)
    {
        return $q->where('ativo', true)->orderBy('ordem')->orderBy('nome');
    }

    public function getFotosUrlAttribute(): array
    {
        return collect($this->fotos ?? [])->map(fn ($f) => str_starts_with($f, 'images/') ? asset($f) : Storage::disk('public')->url($f))->all();
    }

    public function getPrecoAttribute(): string
    {
        return Formata::moeda((float) $this->valor).($this->cobranca === 'hora' ? ' por hora' : ' por período');
    }

    public function podeReservar(): bool
    {
        return $this->ativo && $this->reserva_online && $this->salas;
    }
}
