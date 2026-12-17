<?php

use App\Modules\Identidade\Presentation\ContaController;
use App\Modules\Identidade\Presentation\ExigirSenhaConfirmada;
use App\Modules\Identidade\Presentation\PedidosVinculoController;
use App\Modules\Identidade\Presentation\VerificacaoContatoController;
use Illuminate\Support\Facades\Route;

Route::post('confirmar-senha', [ContaController::class, 'confirmarSenha']);
Route::get('2fa', [ContaController::class, 'estadoDoisFatores']);

Route::middleware(ExigirSenhaConfirmada::class)->group(function (): void {
    Route::post('2fa', [ContaController::class, 'ativarDoisFatores']);
    Route::delete('2fa', [ContaController::class, 'desativarDoisFatores']);
    Route::put('senha', [ContaController::class, 'trocarSenha']);
});

// Conta sem acesso a organização nenhuma também chega aqui (OIK-ADR-0003 §12).
Route::get('pedidos-vinculo', [PedidosVinculoController::class, 'meus']);
Route::post('pedidos-vinculo', [PedidosVinculoController::class, 'pedir'])->middleware('throttle:10,1');

Route::post('verificacao/{tipo}', [VerificacaoContatoController::class, 'pedir'])->whereIn('tipo', ['email', 'celular']);
Route::post('verificacao/{tipo}/confirmar', [VerificacaoContatoController::class, 'confirmar'])->whereIn('tipo', ['email', 'celular']);
