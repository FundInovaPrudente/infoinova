<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model as Eloquent;

/** Um espaço dentro de um pedido de reserva online (carrinho). */
class ReservaOnlineItem extends Eloquent
{
    protected $table = 'reservas_online_itens';
    protected $guarded = ['id'];

    protected $casts = [
        'valor_unitario' => 'decimal:2',
        'unidades' => 'decimal:2',
        'valor_total' => 'decimal:2',
    ];

    public function pedido()
    {
        return $this->belongsTo(ReservaOnline::class, 'reserva_online_id');
    }

    public function espaco()
    {
        return $this->belongsTo(Espaco::class);
    }

    public function sala()
    {
        return $this->belongsTo(Sala::class);
    }

    public function reserva()
    {
        return $this->belongsTo(Reserva::class);
    }

    public function getOpcaoInfoAttribute(): ?array
    {
        return $this->opcao ? $this->espaco?->opcao($this->opcao) : null;
    }

    public function getCobrancaAttribute(): string
    {
        return $this->opcao_info['cobranca'] ?? $this->espaco?->cobranca ?? 'periodo';
    }

    public function getUnidadesTextoAttribute(): string
    {
        $n = rtrim(rtrim(number_format((float) $this->unidades, 2, ',', ''), '0'), ',');
        $um = (float) $this->unidades == 1;

        return $n.' '.match ($this->cobranca) {
            'foto' => $um ? 'foto' : 'fotos',
            'hora' => $um ? 'hora' : 'horas',
            default => $um ? 'período' : 'períodos',
        };
    }
}
