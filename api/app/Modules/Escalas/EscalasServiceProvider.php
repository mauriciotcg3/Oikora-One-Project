<?php

namespace App\Modules\Escalas;

use App\Modules\Escalas\Application\Estrutura\Cargos\Cargos;
use App\Modules\Escalas\Application\Estrutura\Delegacoes\Delegacoes;
use App\Modules\Escalas\Application\Estrutura\Funcoes\Funcoes;
use App\Modules\Escalas\Application\Estrutura\Membros\Habilidades;
use App\Modules\Escalas\Application\Estrutura\Membros\Membros;
use App\Modules\Escalas\Application\Estrutura\Membros\RegrasDeServico;
use App\Modules\Escalas\Application\Estrutura\Ministerios\Ministerios;
use App\Modules\Escalas\Contracts\LiderancaDeMinisterio;
use App\Modules\Escalas\Infrastructure\Console\RodarRotinas;
use App\Modules\Escalas\Infrastructure\Estrutura\CargosPostgres;
use App\Modules\Escalas\Infrastructure\Estrutura\DelegacoesPostgres;
use App\Modules\Escalas\Infrastructure\Estrutura\FuncoesPostgres;
use App\Modules\Escalas\Infrastructure\Estrutura\LiderancaDeMinisterioPostgres;
use App\Modules\Escalas\Infrastructure\Estrutura\Membros\HabilidadesPostgres;
use App\Modules\Escalas\Infrastructure\Estrutura\Membros\MembrosPostgres;
use App\Modules\Escalas\Infrastructure\Estrutura\Membros\RegrasDeServicoPostgres;
use App\Modules\Escalas\Infrastructure\Estrutura\MinisteriosPostgres;
use App\Shared\Modulos\ModuloServiceProvider;

/** Rotas, ouvintes, rotinas e migrations são descobertos por varredura (OIK-SPEC-0006, plan.md §1). */
final class EscalasServiceProvider extends ModuloServiceProvider
{
    protected function nome(): string
    {
        return 'escalas';
    }

    public function register(): void
    {
        parent::register();

        $this->app->bind(LiderancaDeMinisterio::class, LiderancaDeMinisterioPostgres::class);
        $this->app->bind(Ministerios::class, MinisteriosPostgres::class);
        $this->app->bind(Cargos::class, CargosPostgres::class);
        $this->app->bind(Delegacoes::class, DelegacoesPostgres::class);
        $this->app->bind(Funcoes::class, FuncoesPostgres::class);
        $this->app->bind(Membros::class, MembrosPostgres::class);
        $this->app->bind(Habilidades::class, HabilidadesPostgres::class);
        $this->app->bind(RegrasDeServico::class, RegrasDeServicoPostgres::class);
    }

    public function boot(): void
    {
        parent::boot();

        if ($this->app->runningInConsole()) {
            $this->commands([RodarRotinas::class]);
        }
    }
}
