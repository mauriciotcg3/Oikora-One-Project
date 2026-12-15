<?php

namespace App\Modules\Programacao;

use App\Modules\Programacao\Application\Cultos\CadastroDeCultos;
use App\Modules\Programacao\Application\DiasBloqueados\DiasBloqueados;
use App\Modules\Programacao\Contracts\Cultos;
use App\Modules\Programacao\Infrastructure\Console\RodarRotinas;
use App\Modules\Programacao\Infrastructure\CultosPostgres;
use App\Modules\Programacao\Infrastructure\DiasBloqueadosPostgres;
use App\Shared\Modulos\ModuloServiceProvider;

/** Rotas, ouvintes, rotinas e migrations são descobertos por varredura (OIK-SPEC-0006, plan.md §1). */
final class ProgramacaoServiceProvider extends ModuloServiceProvider
{
    protected function nome(): string
    {
        return 'programacao';
    }

    public function register(): void
    {
        parent::register();

        $this->app->bind(Cultos::class, CultosPostgres::class);
        $this->app->bind(CadastroDeCultos::class, CultosPostgres::class);
        $this->app->bind(DiasBloqueados::class, DiasBloqueadosPostgres::class);
    }

    public function boot(): void
    {
        parent::boot();

        if ($this->app->runningInConsole()) {
            $this->commands([RodarRotinas::class]);
        }
    }
}
