<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Support\Arquivo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;

class Usuario extends Authenticatable
{
    use Auditavel;

    const CREATED_AT = 'created';
    const UPDATED_AT = 'modified';

    protected $table = 'usuarios';
    protected $guarded = ['id'];
    protected $hidden = ['senha'];
    protected $rememberTokenName = '';
    protected array $auditoria = ['created_by', 'modified_by'];

    protected $casts = [
        'data_nascimento' => 'date',
        'st_ativo' => 'integer',
    ];

    public function getAuthPassword()
    {
        return $this->senha;
    }

    public function getAuthPasswordName()
    {
        return 'senha';
    }

    public function empresa()
    {
        return $this->belongsTo(Empresa::class);
    }

    public function funcao()
    {
        return $this->belongsTo(Funcao::class);
    }

    public function afastamentos()
    {
        return $this->hasMany(Afastamento::class);
    }

    public function reservas()
    {
        return $this->hasMany(Reserva::class);
    }

    public function scopeColaboradores($q)
    {
        return $q->where('empresa_id', config('infoinova.empresa_casa_id'));
    }

    /** Módulos liberados para a função do usuário. */
    public function modulos(): array
    {
        $funcao = $this->funcao?->funcao;
        $mapa = config('infoinova.permissoes');
        $lista = $mapa[$funcao] ?? [];

        return in_array('*', $lista) ? array_keys(config('infoinova.modulos')) : $lista;
    }

    public function pode(string $modulo): bool
    {
        return in_array($modulo, $this->modulos());
    }

    public function podeEntrar(): bool
    {
        return (int) $this->st_ativo === 1 && count($this->modulos()) > 0;
    }

    public function getIniciaisAttribute(): string
    {
        $partes = collect(explode(' ', trim($this->nome)))
            ->reject(fn ($p) => in_array(Str::lower($p), ['de', 'da', 'do', 'dos', 'das', 'e']))
            ->values();

        return Str::upper(Str::substr($partes->first() ?? '', 0, 1).Str::substr($partes->count() > 1 ? $partes->last() : '', 0, 1));
    }

    public function getFotoUrlAttribute(): ?string
    {
        return Arquivo::url('fotos', $this->foto);
    }

    public function getPrimeiroNomeAttribute(): string
    {
        return Str::title(Str::before(trim($this->nome), ' '));
    }

    public function getNomeExibicaoAttribute(): string
    {
        return mb_convert_case(mb_strtolower($this->nome), MB_CASE_TITLE);
    }
}
