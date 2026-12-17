<?php

use App\Modules\Escalas\Presentation\AutorizarLideranca;
use App\Modules\Escalas\Presentation\Estrutura\DelegacoesController;
use Illuminate\Support\Facades\Route;

Route::middleware(AutorizarLideranca::class.':lidera')->prefix('lideranca/ministerios/{ministerio}/delegacoes')->group(function (): void {
    Route::get('/', [DelegacoesController::class, 'listar']);
    Route::post('/', [DelegacoesController::class, 'conceder']);
    Route::delete('{delegacao}', [DelegacoesController::class, 'retirar'])->whereUuid('delegacao');
});
