<?php

namespace App\Modules\Organizacao;

use App\Modules\Organizacao\Application\CadastroDaOrganizacao;
use App\Modules\Organizacao\Contracts\CatalogoIgrejas;
use App\Modules\Organizacao\Contracts\ConsultaOrganizacoes;
use App\Modules\Organizacao\Contracts\IgrejasPublicas;
use App\Modules\Organizacao\Infrastructure\CadastroDaOrganizacaoEloquent;
use App\Modules\Organizacao\Infrastructure\CatalogoIgrejasPostgres;
use App\Modules\Organizacao\Infrastructure\ConsultaOrganizacoesPostgres;
use App\Modules\Organizacao\Infrastructure\IgrejasPublicasPostgres;
use App\Modules\Organizacao\Presentation\BuscaIgrejasController;
use App\Modules\Organizacao\Presentation\Console\ProvisionarOrganizacao;
use App\Shared\Tenancy\Contracts\OrganizacaoDisponivel;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class OrganizacaoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ConsultaOrganizacoesPostgres::class);
        $this->app->alias(ConsultaOrganizacoesPostgres::class, ConsultaOrganizacoes::class);
        $this->app->alias(ConsultaOrganizacoesPostgres::class, OrganizacaoDisponivel::class);
        $this->app->bind(CatalogoIgrejas::class, CatalogoIgrejasPostgres::class);
        $this->app->bind(IgrejasPublicas::class, IgrejasPublicasPostgres::class);
        $this->app->bind(CadastroDaOrganizacao::class, CadastroDaOrganizacaoEloquent::class);
    }

    public function boot(): void
    {
        // Grupo `painel` definido por Autorizacao: sessão, elevação, organização (RLS) e ator.
        Route::middleware('painel')->prefix('api/v1/painel')->group(__DIR__.'/Presentation/rotas-painel.php');

        // Sem sessão: quem vai pedir vínculo ainda não tem acesso a organização nenhuma (OIK-ADR-0003 §6).
        Route::middleware('throttle:30,1')->get('api/v1/igrejas/busca', BuscaIgrejasController::class);

        if ($this->app->runningInConsole()) {
            $this->commands([ProvisionarOrganizacao::class]);
        }
    }
}
