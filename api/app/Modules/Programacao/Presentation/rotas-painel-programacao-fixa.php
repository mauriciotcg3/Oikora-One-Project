<?php

use App\Modules\Programacao\Presentation\ProgramacaoFixaController;
use Illuminate\Support\Facades\Route;

Route::get('programacoes-fixas', [ProgramacaoFixaController::class, 'listar']);
Route::post('programacoes-fixas', [ProgramacaoFixaController::class, 'criar']);
Route::get('programacoes-fixas/previa', [ProgramacaoFixaController::class, 'previa']);
Route::post('programacoes-fixas/gerar', [ProgramacaoFixaController::class, 'gerar']);
Route::put('programacoes-fixas/{programacao}', [ProgramacaoFixaController::class, 'alterar'])->whereUuid('programacao');
