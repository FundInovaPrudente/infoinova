<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Opções de um espaço na reserva online (ex.: FotoLab com ou sem fotógrafo).
 * Cada opção usa uma sala da agenda e tem seu jeito de cobrar (por hora ou por foto).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('espacos', function (Blueprint $t) {
            $t->json('opcoes')->nullable()->after('salas');
        });
        Schema::table('reservas_online_itens', function (Blueprint $t) {
            $t->string('opcao', 40)->nullable()->after('sala_id');
            $t->unsignedInteger('qtd_fotos')->nullable()->after('opcao');
        });

        DB::table('espacos')->where('slug', 'fotolab')->update([
            'salas' => json_encode([29, 28]),
            'opcoes' => json_encode([
                ['chave' => 'sem_fotografo', 'nome' => 'Sem fotógrafo', 'descricao' => 'Aluguel do estúdio para você ou seu fotógrafo usar.', 'sala_id' => 29, 'cobranca' => 'hora', 'valor' => 50],
                ['chave' => 'com_fotografo', 'nome' => 'Com fotógrafo da Inova', 'descricao' => 'Nosso fotógrafo faz as fotos. Cobrado por foto.', 'sala_id' => 28, 'cobranca' => 'foto', 'valor' => 3],
            ]),
            'observacao_preco' => null,
            'descricao' => 'Estúdio semiprofissional para fotografias corporativas e produtos digitais. Escolha se quer usar o estúdio com o fotógrafo da Inova ou só alugar o espaço.',
        ]);
        DB::table('reservas_online_itens')->whereIn('sala_id', [28, 29])->whereNull('opcao')
            ->update(['opcao' => DB::raw("case when sala_id = 28 then 'com_fotografo' else 'sem_fotografo' end")]);
    }

    public function down(): void
    {
        Schema::table('reservas_online_itens', fn (Blueprint $t) => $t->dropColumn(['opcao', 'qtd_fotos']));
        Schema::table('espacos', fn (Blueprint $t) => $t->dropColumn('opcoes'));
    }
};
