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

    /** Ids das salas desabilitadas para reserva (consultado uma vez por requisição). */
    private static ?array $idsIndisponiveis = null;

    public function datas()
    {
        return $this->hasMany(DataAgenda::class);
    }

    public function bloqueio()
    {
        return $this->hasOne(SalaIndisponibilidade::class);
    }

    public static function idsIndisponiveis(): array
    {
        return self::$idsIndisponiveis ??= self::query()->where(fn ($q) => $q->where('st_disponibilidade', 0)->orWhereNull('st_disponibilidade'))
            ->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    /** Salas oferecidas para reserva (as que fazem parte de algum espaço do catálogo). */
    private static ?array $idsReservaveis = null;

    public static function idsReservaveis(): array
    {
        return self::$idsReservaveis ??= Espaco::all()->flatMap(fn ($e) => collect($e->salas ?? [])
            ->merge(collect($e->opcoes ?? [])->pluck('sala_id')))->map(fn ($id) => (int) $id)->unique()->values()->all();
    }

    public function getReservavelAttribute(): bool
    {
        return in_array((int) $this->id, self::idsReservaveis(), true);
    }

    public static function estaIndisponivel(?int $id): bool
    {
        return $id !== null && in_array($id, self::idsIndisponiveis(), true);
    }

    public static function limparCache(): void
    {
        self::$idsIndisponiveis = null;
    }

    public function getDisponivelAttribute(): bool
    {
        return (bool) $this->st_disponibilidade;
    }

    /** Ex.: "Em reforma · previsão 10/01/2027" */
    public function getAvisoIndisponivelAttribute(): ?string
    {
        if ($this->disponivel) {
            return null;
        }
        $b = $this->bloqueio;

        return collect([$b?->motivo, $b?->previsao ? 'previsão de volta '.$b->previsao->format('d/m/Y') : null])->filter()->join(' · ') ?: null;
    }

    /** Mensagem usada quando alguém tenta reservar uma sala desabilitada. */
    public function mensagemIndisponivel(): string
    {
        return "A sala {$this->nome} está indisponível para reserva".($this->aviso_indisponivel ? " ({$this->aviso_indisponivel})" : '').'.';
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
