<?php

use App\Modules\Programacao\Presentation\CultosController;
use App\Modules\Programacao\Presentation\DiasBloqueadosController;
use Illuminate\Support\Facades\Route;

Route::get('agenda', [CultosController::class, 'agenda']);
Route::get('cultos', [CultosController::class, 'listar']);
Route::post('cultos', [CultosController::class, 'criar']);
Route::put('cultos/{culto}', [CultosController::class, 'alterar'])->whereUuid('culto');
Route::delete('cultos/{culto}', [CultosController::class, 'excluir'])->whereUuid('culto');

Route::get('dias-bloqueados', [DiasBloqueadosController::class, 'listar']);
Route::post('dias-bloqueados', [DiasBloqueadosController::class, 'bloquear']);
Route::delete('dias-bloqueados/{bloqueio}', [DiasBloqueadosController::class, 'desbloquear'])->whereUuid('bloqueio');
