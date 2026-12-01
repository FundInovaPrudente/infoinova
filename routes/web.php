<?php

use App\Http\Controllers;
use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'form'])->name('login');
    Route::post('/login', [LoginController::class, 'entrar']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'sair'])->name('logout');

    Route::get('/', [Controllers\InicioController::class, 'index'])->name('inicio');
    Route::get('/perfil', [Controllers\PerfilController::class, 'edit'])->name('perfil');
    Route::put('/perfil', [Controllers\PerfilController::class, 'update']);

    // Autocomplete (usuários, empresas, setores)
    Route::get('/busca/{tipo}', Controllers\BuscaController::class)->name('busca');

    Route::middleware('modulo:agenda')->get('/agenda', [Controllers\AgendaController::class, 'index'])->name('agenda');

    Route::middleware('modulo:reservas')->group(function () {
        Route::resource('reservas', Controllers\ReservaController::class);
        Route::patch('reservas/{reserva}/datas/{data}/cancelamento', [Controllers\ReservaController::class, 'cancelarData'])->name('reservas.datas.cancelar');
    });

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
