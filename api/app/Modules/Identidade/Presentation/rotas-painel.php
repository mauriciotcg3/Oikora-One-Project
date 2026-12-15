<?php

use App\Modules\Identidade\Presentation\ConvitesController;
use App\Modules\Identidade\Presentation\PedidosVinculoController;
use Illuminate\Support\Facades\Route;

Route::get('acessos', [ConvitesController::class, 'acessos']);
Route::post('convites', [ConvitesController::class, 'convidar']);
Route::delete('convites/{convite}', [ConvitesController::class, 'revogarConvite'])->whereUuid('convite');
Route::delete('acessos/{acesso}', [ConvitesController::class, 'revogarAcesso'])->whereUuid('acesso');

Route::get('pedidos-vinculo', [PedidosVinculoController::class, 'listar']);
Route::post('pedidos-vinculo/{pedido}/ligar', [PedidosVinculoController::class, 'ligar'])->whereUuid('pedido');
Route::post('pedidos-vinculo/{pedido}/criar', [PedidosVinculoController::class, 'criar'])->whereUuid('pedido');
Route::post('pedidos-vinculo/{pedido}/recusar', [PedidosVinculoController::class, 'recusar'])->whereUuid('pedido');
