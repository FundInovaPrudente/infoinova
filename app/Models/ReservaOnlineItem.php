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

    public function getUnidadesTextoAttribute(): string
    {
        $n = rtrim(rtrim(number_format((float) $this->unidades, 2, ',', ''), '0'), ',');
        $hora = $this->espaco?->cobranca === 'hora';

        return $n.' '.($hora ? ((float) $this->unidades == 1 ? 'hora' : 'horas') : ((float) $this->unidades == 1 ? 'período' : 'períodos'));
    }
}
