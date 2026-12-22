<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Motivo e previsão de volta das salas desabilitadas para reserva.
 * A situação em si continua no campo legado `salas.st_disponibilidade`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('salas_indisponibilidade', function (Blueprint $t) {
            $t->id();
            $t->unsignedInteger('sala_id')->unique();
            $t->string('motivo')->nullable();
            $t->date('previsao')->nullable();
            $t->string('created_by')->nullable();
            $t->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('salas_indisponibilidade');
    }
};
