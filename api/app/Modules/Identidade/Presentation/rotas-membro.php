<?php

use App\Modules\Identidade\Presentation\SessaoMembroController;
use Illuminate\Support\Facades\Route;

Route::get('sessao', SessaoMembroController::class);
