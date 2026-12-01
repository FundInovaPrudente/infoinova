<?php

namespace App\Models;

class Vistoria extends Model
{
    protected $table = 'vistorias';
    protected $casts = ['data' => 'date'];

    public const AREAS = [
        'area_externa_a' => 'Bloco A — área externa',
        'area_interna_a' => 'Bloco A — área interna',
        'area_externa_b' => 'Bloco B — área externa',
        'area_interna_b' => 'Bloco B — área interna',
        'area_externa_c' => 'Bloco C — área externa',
        'area_interna_c' => 'Bloco C — área interna',
    ];

    public function usuario()
    {
        return $this->belongsTo(Usuario::class);
    }

    public function anterior()
    {
        return $this->belongsTo(Usuario::class, 'usuario_anterior_id');
    }

    public function areasPreenchidas(): int
    {
        return collect(array_keys(self::AREAS))->filter(fn ($c) => filled($this->$c))->count();
    }
}
