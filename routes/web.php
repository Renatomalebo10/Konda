<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OcorrenciaController;
use App\Http\Controllers\Admin\CategoriaController;
use App\Http\Controllers\Admin\UsuarioController;
use App\Http\Controllers\Admin\EntidadeController;
use App\Http\Controllers\Admin\ServicoController;
use App\Http\Controllers\Admin\MapaController;
use App\Http\Controllers\Admin\RelatorioController;
use App\Http\Controllers\Admin\NotificacaoController;
use App\Http\Controllers\Admin\AuditoriaController;
use App\Http\Controllers\Admin\AtribuicaoController;
use App\Http\Controllers\Admin\ConfiguracaoController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('admin.login'));

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');

    Route::middleware(['admin.auth'])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/ocorrencias', [OcorrenciaController::class, 'index'])->name('ocorrencias.index')
            ->middleware('permission:visualizar_ocorrencias');
        Route::get('/ocorrencias/{ocorrencia}', [OcorrenciaController::class, 'show'])->name('ocorrencias.show');
        Route::get('/ocorrencias/{ocorrencia}/editar', [OcorrenciaController::class, 'edit'])->name('ocorrencias.edit');
        Route::put('/ocorrencias/{ocorrencia}', [OcorrenciaController::class, 'update'])->name('ocorrencias.update');
        Route::patch('/ocorrencias/{ocorrencia}/estado', [OcorrenciaController::class, 'alterarEstado'])->name('ocorrencias.estado');
        Route::patch('/ocorrencias/{ocorrencia}/prioridade', [OcorrenciaController::class, 'alterarPrioridade'])->name('ocorrencias.prioridade');
        Route::patch('/ocorrencias/{ocorrencia}/validar', [OcorrenciaController::class, 'validar'])->name('ocorrencias.validar');
        Route::get('/ocorrencias/{ocorrencia}/relatorio', [OcorrenciaController::class, 'relatorio'])->name('ocorrencias.relatorio')
            ->middleware('permission:visualizar_relatorios');
        Route::delete('/ocorrencias/{ocorrencia}', [OcorrenciaController::class, 'destroy'])->name('ocorrencias.destroy');
        Route::post('/ocorrencias/{ocorrencia}/anexos', [OcorrenciaController::class, 'anexar'])->name('ocorrencias.anexos');

        Route::get('/ocorrencias/{ocorrencia}/encaminhar', [AtribuicaoController::class, 'create'])->name('ocorrencias.encaminhar');
        Route::post('/ocorrencias/{ocorrencia}/encaminhar', [AtribuicaoController::class, 'store'])->name('ocorrencias.encaminhar.store');

        Route::post('/ocorrencias/{ocorrencia}/aceitar', [OcorrenciaController::class, 'aceitarAtendimento'])->name('ocorrencias.aceitar');
        Route::post('/ocorrencias/{ocorrencia}/resolver', [OcorrenciaController::class, 'resolver'])->name('ocorrencias.resolver');
        Route::post('/ocorrencias/{ocorrencia}/atualizacoes', [OcorrenciaController::class, 'registrarObservacao'])->name('ocorrencias.atualizacoes');

        Route::resource('categorias', CategoriaController::class)
            ->middleware('permission:gestao_categorias');
        Route::resource('usuarios', UsuarioController::class)->except('show')
            ->middleware('permission:gestao_usuarios');
        Route::patch('/usuarios/{usuario}/estado', [UsuarioController::class, 'alterarEstado'])->name('usuarios.estado')
            ->middleware('permission:gestao_usuarios');
        Route::resource('entidades', EntidadeController::class)->except('show')
            ->middleware('permission:gestao_entidades');
        Route::patch('/entidades/{entidade}/estado', [EntidadeController::class, 'alterarEstado'])->name('entidades.estado')
            ->middleware('permission:gestao_entidades');
        Route::resource('servicos', ServicoController::class)->except('show')
            ->middleware('permission:gestao_entidades');

        Route::get('/mapa', [MapaController::class, 'index'])->name('mapa')
            ->middleware('permission:visualizar_mapa');
        Route::get('/mapa/dados', [MapaController::class, 'dados'])->name('mapa.dados');

        Route::get('/relatorios', [RelatorioController::class, 'index'])->name('relatorios.index')
            ->middleware('permission:visualizar_relatorios');
        Route::get('/relatorios/exportar', [RelatorioController::class, 'exportar'])->name('relatorios.exportar')
            ->middleware('permission:visualizar_relatorios');

        Route::get('/notificacoes', [NotificacaoController::class, 'index'])->name('notificacoes.index');
        Route::patch('/notificacoes/{notificacao}/ler', [NotificacaoController::class, 'marcarComoLida'])->name('notificacoes.ler');

        Route::get('/auditoria', [AuditoriaController::class, 'index'])->name('auditoria.index')
            ->middleware('permission:visualizar_auditoria');

        Route::get('/configuracoes', [ConfiguracaoController::class, 'index'])->name('configuracoes.index')
            ->middleware('permission:gestao_configuracoes');
        Route::put('/configuracoes', [ConfiguracaoController::class, 'update'])->name('configuracoes.update')
            ->middleware('permission:gestao_configuracoes');
    });
});
