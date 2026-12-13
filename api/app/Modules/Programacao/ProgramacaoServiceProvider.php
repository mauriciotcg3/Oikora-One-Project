<?php

namespace App\Modules\Programacao;

use App\Modules\Programacao\Infrastructure\Console\RodarRotinas;
use App\Shared\Modulos\ModuloServiceProvider;

/** Rotas, ouvintes, rotinas e migrations são descobertos por varredura (OIK-SPEC-0006, plan.md §1). */
final class ProgramacaoServiceProvider extends ModuloServiceProvider
{
    protected function nome(): string
    {
        return 'programacao';
    }

    public function boot(): void
    {
        parent::boot();

        if ($this->app->runningInConsole()) {
            $this->commands([RodarRotinas::class]);
        }
    }
}
