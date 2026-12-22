<?php

use App\Http\Controllers;
use App\Http\Controllers\Auth\CadastroController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Portal\ReservarController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'form'])->name('login');
    Route::post('/login', [LoginController::class, 'entrar']);
    Route::get('/cadastro', [CadastroController::class, 'form'])->name('cadastro');
    Route::post('/cadastro', [CadastroController::class, 'store']);
});

// Catálogo de espaços: aberto a qualquer pessoa (para reservar é preciso entrar).
Route::get('/espacos', [ReservarController::class, 'catalogo'])->name('reservar.catalogo');
Route::get('/espacos/{espaco}', [ReservarController::class, 'espaco'])->name('reservar.espaco');
Route::get('/espacos/{espaco}/disponibilidade', [ReservarController::class, 'disponibilidade'])->name('reservar.disponibilidade');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'sair'])->name('logout');

    Route::get('/', [Controllers\InicioController::class, 'index'])->name('inicio');
    Route::get('/perfil', [Controllers\PerfilController::class, 'edit'])->name('perfil');
    Route::put('/perfil', [Controllers\PerfilController::class, 'update']);

    // Autocomplete (usuários, empresas, setores)
    Route::get('/busca/{tipo}', Controllers\BuscaController::class)->name('busca');

    // Área de reserva (todos os papéis, inclusive Visitante e Empresa)
    Route::middleware('modulo:reservar')->group(function () {
        Route::post('/espacos/{espaco}/reservar', [ReservarController::class, 'store'])->name('reservar.store');
        Route::get('/minhas-reservas', [ReservarController::class, 'minhas'])->name('reservar.minhas');
        Route::get('/minhas-reservas/{reservaOnline}', [ReservarController::class, 'show'])->name('reservar.show');
        Route::post('/minhas-reservas/{reservaOnline}/comprovante', [ReservarController::class, 'enviarComprovante'])->name('reservar.comprovante');
        Route::get('/minhas-reservas/{reservaOnline}/comprovante', [ReservarController::class, 'verComprovante'])->name('reservar.comprovante.ver');
        Route::post('/minhas-reservas/{reservaOnline}/cancelar', [ReservarController::class, 'cancelar'])->name('reservar.cancelar');
        Route::post('/minhas-reservas/{reservaOnline}/espacos', [ReservarController::class, 'adicionarItem'])->name('reservar.itens.store');
        Route::delete('/minhas-reservas/{reservaOnline}/espacos/{item}', [ReservarController::class, 'removerItem'])->name('reservar.itens.destroy');
        Route::patch('/minhas-reservas/{reservaOnline}/espacos/{item}/opcao', [ReservarController::class, 'alterarOpcao'])->name('reservar.itens.opcao');
    });

    // Acompanhamento das reservas online (admin, gestor, eventos)
    Route::middleware('modulo:reservas_online')->prefix('reservas-online')->name('reservas-online.')->group(function () {
        Route::get('/', [Controllers\ReservaOnlineController::class, 'index'])->name('index');
        Route::get('/espacos', [Controllers\ReservaOnlineController::class, 'espacos'])->name('espacos');
        Route::get('/espacos/{espaco}/editar', [Controllers\ReservaOnlineController::class, 'editarEspaco'])->name('espacos.edit');
        Route::put('/espacos/{espaco}', [Controllers\ReservaOnlineController::class, 'atualizarEspaco'])->name('espacos.update');
        Route::get('/{reservaOnline}', [Controllers\ReservaOnlineController::class, 'show'])->whereNumber('reservaOnline')->name('show');
        Route::post('/{reservaOnline}/confirmar', [Controllers\ReservaOnlineController::class, 'confirmar'])->whereNumber('reservaOnline')->name('confirmar');
        Route::post('/{reservaOnline}/cancelar', [Controllers\ReservaOnlineController::class, 'cancelar'])->whereNumber('reservaOnline')->name('cancelar');
        Route::patch('/{reservaOnline}/itens/{item}/opcao', [Controllers\ReservaOnlineController::class, 'alterarOpcao'])->whereNumber('reservaOnline')->name('itens.opcao');
        Route::get('/{reservaOnline}/comprovante', [Controllers\ReservaOnlineController::class, 'comprovante'])->whereNumber('reservaOnline')->name('comprovante');
    });

    // A empresa vê a própria cota de impressão
    Route::middleware('modulo:minhas_impressoes')->get('/minhas-impressoes', [Controllers\ImpressaoController::class, 'minhas'])->name('impressoes.minhas');

    // Controle de impressão das empresas (feito pela recepção)
    Route::middleware('modulo:impressoes')->group(function () {
        Route::get('/impressoes', [Controllers\ImpressaoController::class, 'index'])->name('impressoes.index');
        Route::get('/impressoes/uso', [Controllers\ImpressaoController::class, 'uso'])->name('impressoes.uso');
        Route::post('/impressoes', [Controllers\ImpressaoController::class, 'store'])->name('impressoes.store');
        Route::delete('/impressoes/{impressao}', [Controllers\ImpressaoController::class, 'destroy'])->name('impressoes.destroy');
    });

    // Patrimônio: materiais de cada sala
    Route::middleware('modulo:patrimonio')->prefix('patrimonio')->name('patrimonio.')->group(function () {
        Route::get('/', [Controllers\PatrimonioController::class, 'index'])->name('index');
        Route::get('/novo', [Controllers\PatrimonioController::class, 'create'])->name('create');
        Route::post('/', [Controllers\PatrimonioController::class, 'store'])->name('store');
        Route::get('/salas/{sala}', [Controllers\PatrimonioController::class, 'sala'])->name('sala');
        Route::get('/materiais/{item}/editar', [Controllers\PatrimonioController::class, 'edit'])->name('edit');
        Route::put('/materiais/{item}', [Controllers\PatrimonioController::class, 'update'])->name('update');
        Route::patch('/materiais/{item}/estado', [Controllers\PatrimonioController::class, 'estado'])->name('estado');
        Route::delete('/materiais/{item}', [Controllers\PatrimonioController::class, 'destroy'])->name('destroy');
    });

    Route::middleware('modulo:agenda')->get('/agenda', [Controllers\AgendaController::class, 'index'])->name('agenda');

    Route::middleware('modulo:reservas')->group(function () {
        Route::resource('reservas', Controllers\ReservaController::class);
        Route::post('reservas/{reserva}/trocar-sala', [Controllers\ReservaController::class, 'trocarSala'])->name('reservas.trocar-sala');
        Route::patch('reservas/{reserva}/datas/{data}/cancelamento', [Controllers\ReservaController::class, 'cancelarData'])->name('reservas.datas.cancelar');
    });

    Route::middleware('modulo:salas')->patch('/salas/{sala}/disponibilidade', [Controllers\SalaController::class, 'disponibilidade'])->name('salas.disponibilidade');
    Route::middleware('modulo:salas')->resource('salas', Controllers\SalaController::class)->parameters(['salas' => 'sala']);
    Route::middleware('modulo:eventos')->resource('eventos', Controllers\EventoController::class);
    Route::middleware('modulo:visitas')->resource('visitas', Controllers\VisitaController::class);
    Route::middleware('modulo:usuarios')->resource('usuarios', Controllers\UsuarioController::class);

    Route::middleware('modulo:empresas')->group(function () {
        Route::resource('empresas', Controllers\EmpresaController::class);
        Route::post('empresas/{empresa}/setores', [Controllers\EmpresaController::class, 'adicionarSetor'])->name('empresas.setores.store');
        Route::delete('empresas/{empresa}/setores/{setor}', [Controllers\EmpresaController::class, 'removerSetor'])->name('empresas.setores.destroy');
        Route::post('empresas/{empresa}/contratos', [Controllers\EmpresaController::class, 'adicionarContrato'])->name('empresas.contratos.store');
        Route::delete('empresas/{empresa}/contratos/{contrato}', [Controllers\EmpresaController::class, 'removerContrato'])->name('empresas.contratos.destroy');
    });

    Route::middleware('modulo:afastamentos')->resource('afastamentos', Controllers\AfastamentoController::class);
    Route::middleware('modulo:abonos')->get('/abonos', [Controllers\AbonoController::class, 'index'])->name('abonos');
    Route::middleware('modulo:vistorias')->resource('vistorias', Controllers\VistoriaController::class);

    Route::middleware('modulo:os')->group(function () {
        Route::resource('ordens-servico', Controllers\OrdemServicoController::class)->parameters(['ordens-servico' => 'os']);
        Route::post('ordens-servico/{os}/andamentos', [Controllers\OrdemServicoController::class, 'andamento'])->name('ordens-servico.andamentos.store');
    });

    Route::middleware('modulo:relatorios')->prefix('relatorios')->name('relatorios.')->group(function () {
        Route::get('/', [Controllers\RelatorioController::class, 'index'])->name('index');
        Route::get('/reservas', [Controllers\RelatorioController::class, 'reservas'])->name('reservas');
        Route::get('/afastamentos', [Controllers\RelatorioController::class, 'afastamentos'])->name('afastamentos');
        Route::get('/eventos', [Controllers\RelatorioController::class, 'eventos'])->name('eventos');
    });

    Route::middleware('modulo:configuracoes')->prefix('configuracoes')->name('configuracoes.')->group(function () {
        Route::get('/', [Controllers\ConfiguracaoController::class, 'index'])->name('index');
        Route::get('/{cadastro}', [Controllers\ConfiguracaoController::class, 'show'])->name('show');
        Route::post('/{cadastro}', [Controllers\ConfiguracaoController::class, 'store'])->name('store');
        Route::put('/{cadastro}/{id}', [Controllers\ConfiguracaoController::class, 'update'])->name('update');
        Route::delete('/{cadastro}/{id}', [Controllers\ConfiguracaoController::class, 'destroy'])->name('destroy');
    });
});
