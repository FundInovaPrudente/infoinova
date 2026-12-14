<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Patrimônio: materiais de cada sala (usa a tabela `salas` que já existe).
 * Cria também a função "Patrimônio" e coloca o Sergio (sergioalmeida) nela.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patrimonio_itens', function (Blueprint $t) {
            $t->id();
            $t->integer('sala_id')->index();          // tabela `salas` do sistema antigo
            $t->string('titulo');
            $t->string('estado', 20)->index();        // novo | bom | regular | ruim | inservivel
            $t->unsignedInteger('quantidade')->default(1);
            $t->string('observacao')->nullable();
            $t->string('created_by')->nullable();
            $t->string('updated_by')->nullable();
            $t->timestamps();
        });

        // Função nova (tabela `funcoes` do sistema antigo). O que ela acessa fica em config/infoinova.php.
        if (! DB::table('funcoes')->where('funcao', 'patrimonio')->exists()) {
            DB::table('funcoes')->insert([
                'funcao' => 'patrimonio',
                'titulo' => 'Patrimônio',
                'created_at' => now(),
                'created_by' => 'Sistema',
            ]);
        }
        $id = DB::table('funcoes')->where('funcao', 'patrimonio')->value('id');
        DB::table('usuarios')->where('username', 'sergioalmeida')->update([
            'funcao_id' => $id,
            'modified' => now(),
            'modified_by' => 'Sistema (acesso Patrimônio)',
        ]);
    }

    public function down(): void
    {
        $eventos = DB::table('funcoes')->where('funcao', 'eventos')->value('id');
        $patrimonio = DB::table('funcoes')->where('funcao', 'patrimonio')->value('id');
        if ($patrimonio) {
            DB::table('usuarios')->where('funcao_id', $patrimonio)->update(['funcao_id' => $eventos]);
            DB::table('funcoes')->where('id', $patrimonio)->delete();
        }
        Schema::dropIfExists('patrimonio_itens');
    }
};
