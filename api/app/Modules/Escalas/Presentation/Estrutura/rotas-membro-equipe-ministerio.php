<?php

use App\Modules\Escalas\Presentation\AutorizarLideranca;
use App\Modules\Escalas\Presentation\Estrutura\FuncoesController;
use App\Modules\Escalas\Presentation\Estrutura\MembrosController;
use Illuminate\Support\Facades\Route;

Route::middleware(AutorizarLideranca::class.':lidera')->prefix('lideranca/ministerios/{ministerio}')->whereUuid(['membro', 'funcao'])->group(function (): void {
    Route::get('membros', [MembrosController::class, 'listar']);
    Route::post('membros', [MembrosController::class, 'incluir']);
    Route::delete('membros/{membro}', [MembrosController::class, 'remover']);
    Route::put('membros/{membro}/habilidades', [MembrosController::class, 'habilidades']);
    Route::get('membros/{membro}/regras', [MembrosController::class, 'regras']);
    Route::put('membros/{membro}/regras', [MembrosController::class, 'definirRegras']);

    Route::get('funcoes', [FuncoesController::class, 'listar']);
    Route::post('funcoes', [FuncoesController::class, 'criar']);
    Route::put('funcoes/ordem', [FuncoesController::class, 'ordenar']);
    Route::put('funcoes/{funcao}', [FuncoesController::class, 'alterar']);
});
