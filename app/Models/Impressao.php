<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model as Eloquent;
use Illuminate\Support\Carbon;

class Impressao extends Eloquent
{
    protected $table = 'impressoes';
    protected $guarded = ['id'];
    protected $casts = ['data' => 'date', 'excedente' => 'boolean'];

    /** A coluna `data` é DATE: grava só o dia. */
    public function setDataAttribute($valor): void
    {
        $this->attributes['data'] = Carbon::parse($valor)->toDateString();
    }

    public function empresa()
    {
        return $this->belongsTo(Empresa::class);
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class);
    }

    public function getQuemAttribute(): ?string
    {
        return $this->usuario?->nome_exibicao ?? $this->impresso_por;
    }

    /** Folhas já usadas pela empresa no dia e no mês da data informada. */
    public static function uso(int $empresaId, $data, ?int $ignorar = null): array
    {
        $d = Carbon::parse($data);
        $base = static::where('empresa_id', $empresaId)->when($ignorar, fn ($q) => $q->where('id', '!=', $ignorar));

        return [
            'dia' => (int) (clone $base)->whereDate('data', $d->toDateString())->sum('folhas'),
            'mes' => (int) (clone $base)->whereBetween('data', [$d->copy()->startOfMonth()->toDateString(), $d->copy()->endOfMonth()->toDateString()])->sum('folhas'),
        ];
    }

    public static function limites(): array
    {
        return ['dia' => config('infoinova.impressao.limite_dia'), 'mes' => config('infoinova.impressao.limite_mes')];
    }
}
