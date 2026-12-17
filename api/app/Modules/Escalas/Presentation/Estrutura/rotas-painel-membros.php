<?php

use App\Modules\Escalas\Presentation\Estrutura\MembrosController;
use Illuminate\Support\Facades\Route;

Route::prefix('ministerios/{ministerio}/membros')->whereUuid(['ministerio', 'membro'])->group(function (): void {
    Route::get('/', [MembrosController::class, 'listarNoPainel']);
    Route::post('/', [MembrosController::class, 'incluirNoPainel']);
    Route::delete('{membro}', [MembrosController::class, 'removerNoPainel']);
});
