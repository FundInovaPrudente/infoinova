<?php

namespace App\Models;

use App\Support\Arquivo;
use Illuminate\Support\Carbon;

class Afastamento extends Model
{
    protected $table = 'afastamentos';

    protected $casts = ['data_inicio' => 'date', 'data_termino' => 'date'];

    public function usuario()
    {
        return $this->belongsTo(Usuario::class);
    }

    public function tipo()
    {
        return $this->belongsTo(TipoAfastamento::class, 'tipo_afastamento_id');
    }

    /** Afastamentos que cobrem o dia informado. */
    public function scopeNoDia($q, $dia)
    {
        $dia = Carbon::parse($dia)->toDateString();

        return $q->where('data_inicio', '<=', $dia)
            ->where(fn ($q) => $q->where('data_termino', '>=', $dia)
                ->orWhere(fn ($q) => $q->whereNull('data_termino')->where('data_inicio', $dia)));
    }

    public function getArquivoUrlAttribute(): ?string
    {
        return Arquivo::url('afastamentos', $this->arquivo);
    }

    public function getDuracaoAttribute(): string
    {
        if ($this->horas && $this->horas !== '00:00:00') {
            return substr($this->horas, 0, 5).' h';
        }
        $dias = $this->dias ?: ($this->data_termino ? $this->data_inicio->diffInDays($this->data_termino) + 1 : 1);

        return $dias.' '.($dias == 1 ? 'dia' : 'dias');
    }
}
