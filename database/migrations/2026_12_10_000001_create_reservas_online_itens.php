<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Carrinho de espaços: uma reserva online (o "pedido") passa a ter vários espaços,
 * todos com as mesmas datas e horários. Cada espaço vira uma reserva própria na agenda.
 * As reservas online já feitas viram pedidos de 1 espaço.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservas_online_itens', function (Blueprint $t) {
            $t->id();
            $t->foreignId('reserva_online_id')->constrained('reservas_online')->cascadeOnDelete();
            $t->foreignId('espaco_id')->constrained('espacos');
            $t->integer('sala_id')->index();
            $t->decimal('valor_unitario', 10, 2);
            $t->decimal('unidades', 8, 2);
            $t->decimal('valor_total', 10, 2);
            $t->integer('reserva_id')->nullable();   // reserva criada na agenda ao confirmar
            $t->timestamps();
        });

        $agora = now();
        foreach (DB::table('reservas_online')->get() as $ro) {
            DB::table('reservas_online_itens')->insert([
                'reserva_online_id' => $ro->id,
                'espaco_id' => $ro->espaco_id,
                'sala_id' => $ro->sala_id,
                'valor_unitario' => $ro->valor_unitario,
                'unidades' => $ro->unidades,
                'valor_total' => $ro->valor_total,
                'reserva_id' => $ro->reserva_id,
                'created_at' => $ro->created_at ?? $agora,
                'updated_at' => $agora,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('reservas_online_itens');
    }
};
