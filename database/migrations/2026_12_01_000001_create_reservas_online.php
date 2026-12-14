<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Reserva online de espaços. Só cria tabelas novas: as tabelas do sistema
 * antigo (reservas, datas, salas…) continuam como estão. Quando o pagamento
 * é confirmado, a reserva é gravada em `reservas` + `datas`, como sempre foi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('espacos', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->string('nome');
            $t->text('descricao')->nullable();
            $t->string('capacidade')->nullable();          // texto livre: "200 lugares", "16 computadores"
            $t->string('cobranca', 10)->default('periodo'); // periodo | hora
            $t->decimal('valor', 10, 2)->default(0);
            $t->text('observacao_preco')->nullable();
            $t->json('salas');                              // ids da tabela `salas` que atendem este espaço
            $t->json('fotos')->nullable();
            $t->boolean('reserva_online')->default(true);
            $t->string('motivo_sem_reserva')->nullable();
            $t->boolean('ativo')->default(true);
            $t->unsignedSmallInteger('ordem')->default(0);
            $t->timestamps();
        });

        Schema::create('reservas_online', function (Blueprint $t) {
            $t->id();
            $t->string('codigo', 20)->unique();
            $t->integer('usuario_id')->index();
            $t->integer('empresa_id')->nullable();
            $t->foreignId('espaco_id')->constrained('espacos');
            $t->integer('sala_id')->nullable();
            $t->string('status', 20)->index();             // pre_reserva | em_analise | confirmada | cancelada | expirada
            $t->string('tematica');
            $t->unsignedInteger('qtd_participantes')->nullable();
            $t->text('observacoes')->nullable();
            $t->string('contato_nome');
            $t->string('contato_telefone', 45);
            $t->decimal('valor_unitario', 10, 2);
            $t->decimal('unidades', 8, 2);
            $t->decimal('valor_total', 10, 2);
            $t->dateTime('expira_em')->nullable();
            $t->string('comprovante')->nullable();
            $t->dateTime('comprovante_em')->nullable();
            $t->dateTime('confirmada_em')->nullable();
            $t->string('confirmada_por')->nullable();
            $t->dateTime('cancelada_em')->nullable();
            $t->string('cancelada_por')->nullable();
            $t->string('motivo_cancelamento')->nullable();
            $t->integer('reserva_id')->nullable();         // reserva criada na tabela antiga ao confirmar
            $t->timestamps();
        });

        Schema::create('reservas_online_datas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('reserva_online_id')->constrained('reservas_online')->cascadeOnDelete();
            $t->date('data')->index();
            $t->string('periodo', 20)->nullable();
            $t->time('horario_inicio');
            $t->time('horario_termino');
        });

        $agora = now();
        $fotos = fn (string $slug, int $n) => json_encode(array_map(fn ($i) => "images/espacos/$slug-$i.jpg", range(1, $n)));
        $espacos = [
            ['auditorio', 'Auditório', 'Ideal para palestras, fóruns e congressos de grande porte. A melhor escolha para eventos que exigem formalidades.', '200 lugares', 'periodo', 400, [8], 2],
            ['anfiteatro', 'Anfiteatro', 'Ideal para cursos, palestras e treinamentos com um número intermediário de participantes.', '48 lugares', 'periodo', 200, [19], 2],
            ['coworking', 'Coworking', 'Ambiente inovador para quem precisa oferecer seus cursos e palestras em um espaço de formato diferenciado.', '70 pessoas', 'periodo', 250, [10], 2],
            ['espaco-coffee', 'Espaço Coffee', 'Destinado para proporcionar maior interação entre os participantes do evento, com possibilidade de alocar banners e stands.', '200 pessoas', 'periodo', 150, [18], 2],
            ['fotolab', 'FotoLab', 'Estúdio semiprofissional para fotografias corporativas e produtos digitais.', null, 'hora', 50, [29], 2],
            ['inovacast', 'InovaCast', 'Estúdio semiprofissional para gravação de entrevistas em vídeo (videocast).', '4 microfones', 'hora', 45, [20], 1],
            ['inovalab', 'Laboratório de Informática - InovaLab', 'Espaço equipado com computadores e internet de alta velocidade.', '16 computadores', 'periodo', 400, [31], 2],
            ['lab-1', 'Laboratório de Informática - Lab 1', 'Espaço equipado com computadores e internet de alta velocidade.', '20 computadores', 'periodo', 300, [9], 2],
            ['salas-de-aula', 'Salas de Aula', 'Para cursos, treinamentos, aplicação de provas e atividades que não precisam de estrutura tecnológica.', '30 lugares', 'periodo', 100, [12, 16], 2],
            ['sala-de-reuniao', 'Sala de Reunião', 'A privacidade que você precisa para se reunir com seu time, cliente ou fornecedor.', '10 lugares', 'hora', 15, [11, 21, 30], 2],
            ['sala-de-treinamento', 'Sala de Treinamento', 'Com mesas redondas que permitem maior interação entre as pessoas, o ambiente é ideal para ministrar cursos e treinamentos.', '30 lugares', 'hora', 20, [7], 2],
        ];
        foreach ($espacos as $i => [$slug, $nome, $desc, $cap, $cobranca, $valor, $salas, $nFotos]) {
            DB::table('espacos')->insert([
                'slug' => $slug, 'nome' => $nome, 'descricao' => $desc, 'capacidade' => $cap,
                'cobranca' => $cobranca, 'valor' => $valor, 'salas' => json_encode($salas),
                'fotos' => $fotos($slug, $nFotos), 'ordem' => $i + 1,
                'reserva_online' => $slug !== 'coworking',
                'motivo_sem_reserva' => $slug === 'coworking' ? 'Somente para eventos internos' : null,
                'observacao_preco' => $slug === 'fotolab' ? 'Com nosso fotógrafo: R$ 3,00 por foto (fale com a equipe). A reserva online é para o aluguel do estúdio a fotógrafos, por hora.' : null,
                'created_at' => $agora, 'updated_at' => $agora,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('reservas_online_datas');
        Schema::dropIfExists('reservas_online');
        Schema::dropIfExists('espacos');
    }
};
