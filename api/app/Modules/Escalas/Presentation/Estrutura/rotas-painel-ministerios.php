<?php

use App\Modules\Escalas\Presentation\Estrutura\CargosController;
use App\Modules\Escalas\Presentation\Estrutura\MinisteriosController;
use Illuminate\Support\Facades\Route;

Route::get('ministerios', [MinisteriosController::class, 'listar']);
Route::post('ministerios', [MinisteriosController::class, 'criar']);
Route::put('ministerios/{ministerio}', [MinisteriosController::class, 'alterar'])->whereUuid('ministerio');
Route::delete('ministerios/{ministerio}', [MinisteriosController::class, 'excluir'])->whereUuid('ministerio');

Route::get('ministerios/{ministerio}/cargos', [CargosController::class, 'listar'])->whereUuid('ministerio');
Route::post('ministerios/{ministerio}/cargos', [CargosController::class, 'criar'])->whereUuid('ministerio');
Route::put('cargos/{cargo}', [CargosController::class, 'alterar'])->whereUuid('cargo');
Route::delete('cargos/{cargo}', [CargosController::class, 'excluir'])->whereUuid('cargo');
Route::put('cargos/{cargo}/ocupante', [CargosController::class, 'ocupante'])->whereUuid('cargo');
