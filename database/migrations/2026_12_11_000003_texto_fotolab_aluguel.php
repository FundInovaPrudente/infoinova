<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Troca "cessão" por "aluguel" nos textos do FotoLab (a palavra confundia os clientes). */
return new class extends Migration
{
    public function up(): void
    {
        $e = DB::table('espacos')->where('slug', 'fotolab')->first();
        if (! $e) {
            return;
        }
        $trocar = fn (?string $t) => $t === null ? null : str_replace(
            ['Cessão do estúdio', 'cessão do estúdio', 'só a cessão do espaço', 'cessão'],
            ['Aluguel do estúdio', 'aluguel do estúdio', 'só alugar o espaço', 'aluguel'],
            $t
        );
        $opcoes = json_decode($e->opcoes ?? 'null', true);
        if (is_array($opcoes)) {
            foreach ($opcoes as &$o) {
                $o['descricao'] = $trocar($o['descricao'] ?? null);
            }
        }
        DB::table('espacos')->where('id', $e->id)->update([
            'descricao' => $trocar($e->descricao),
            'observacao_preco' => $trocar($e->observacao_preco),
            'opcoes' => is_array($opcoes) ? json_encode($opcoes, JSON_UNESCAPED_UNICODE) : $e->opcoes,
        ]);
    }

    public function down(): void
    {
        //
    }
};
