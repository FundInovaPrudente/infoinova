<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Controle de impressão das empresas (cota de folhas por dia e por mês). Tabela nova. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('impressoes', function (Blueprint $t) {
            $t->id();
            $t->integer('empresa_id')->index();           // tabela `empresas` do sistema antigo
            $t->integer('usuario_id')->nullable();         // quem imprimiu (pessoa da empresa), se informado
            $t->string('impresso_por')->nullable();        // nome digitado, quando a pessoa não tem cadastro
            $t->date('data')->index();
            $t->unsignedSmallInteger('folhas');
            $t->boolean('excedente')->default(false);      // passou da cota do dia ou do mês
            $t->string('observacao')->nullable();
            $t->string('registrado_por');                  // colaborador da Inova que lançou
            $t->timestamps();
            $t->index(['empresa_id', 'data']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('impressoes');
    }
};
