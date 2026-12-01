<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('infoinova:senha {login : usuário ou e-mail}', function (string $login) {
    $usuario = \App\Models\Usuario::where('username', $login)->orWhere('email', $login)->first();
    if (! $usuario) {
        return $this->error("Nenhum usuário com usuário ou e-mail \"$login\".");
    }
    $senha = $this->secret("Nova senha para {$usuario->nome}");
    if (strlen((string) $senha) < 6) {
        return $this->error('A senha precisa ter pelo menos 6 caracteres.');
    }
    if ($senha !== $this->secret('Repita a senha')) {
        return $this->error('As senhas não conferem.');
    }
    $usuario->senha = \Illuminate\Support\Facades\Hash::make($senha);
    $usuario->saveQuietly();
    $this->info('Senha alterada. Já pode entrar com "'.($usuario->username ?: $usuario->email).'".');
})->purpose('Define uma nova senha para um usuário do InfoInova');

Artisan::command('infoinova:importar {arquivo=storage/app/private/infoinova.sql}', function (string $arquivo) {
    $caminho = base_path($arquivo);
    if (! is_file($caminho)) {
        return $this->error("Arquivo não encontrado: $caminho");
    }
    $db = \Illuminate\Support\Facades\DB::connection();
    $this->warn("Importando para o banco \"{$db->getDatabaseName()}\". As tabelas do sistema serão recriadas com os dados do arquivo.");
    if (! $this->confirm('Continuar?', true)) {
        return;
    }
    $db->unprepared('SET FOREIGN_KEY_CHECKS=0');
    $bloco = '';
    $total = 0;
    $fh = fopen($caminho, 'r');
    while (($linha = fgets($fh)) !== false) {
        $t = trim($linha);
        if ($bloco === '' && ($t === '' || str_starts_with($t, '--'))) {
            continue;
        }
        $bloco .= $linha;
        if (str_ends_with($t, ';')) {
            $db->unprepared($bloco);
            $bloco = '';
            if (++$total % 50 === 0) {
                $this->output->write('.');
            }
        }
    }
    fclose($fh);
    $db->unprepared('SET FOREIGN_KEY_CHECKS=1');
    $this->newLine();
    $this->info('Pronto: '.$db->table('usuarios')->count().' usuários, '.$db->table('reservas')->count().' reservas importadas.');
})->purpose('Importa o dump do banco antigo usando a conexão do .env');

// Libera horários de pré-reservas que passaram do prazo sem comprovante.
// (Também é feito automaticamente sempre que alguém abre as telas de reserva.)
\Illuminate\Support\Facades\Schedule::call(fn () => \App\Models\ReservaOnline::expirarVencidas())->everyFifteenMinutes()->name('expirar-reservas-online');
