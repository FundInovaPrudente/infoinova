<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model as Eloquent;
use Illuminate\Support\Facades\Auth;

/** Material de uma sala (patrimônio). */
class PatrimonioItem extends Eloquent
{
    protected $table = 'patrimonio_itens';
    protected $guarded = ['id'];
    protected $casts = ['quantidade' => 'integer'];

    protected static function booted(): void
    {
        static::creating(fn ($i) => $i->created_by ??= Auth::user()?->nome);
        static::saving(fn ($i) => $i->updated_by = Auth::user()?->nome);
    }

    public function sala()
    {
        return $this->belongsTo(Sala::class);
    }

    public static function estados(): array
    {
        return config('infoinova.patrimonio_estados');
    }

    public function getEstadoLabelAttribute(): string
    {
        return self::estados()[$this->estado][0] ?? ucfirst($this->estado);
    }

    public function getEstadoCorAttribute(): string
    {
        return self::estados()[$this->estado][1] ?? '';
    }
}
