<?php

namespace App\Shared\Modulos;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use LogicException;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;

/**
 * Provider de módulo que se registra por varredura da própria pasta: migrations, rotas do painel e da área
 * do membro, ouvintes (`Application/<Assunto>/Reacoes`) e rotinas. O módulo concreto só diz o nome.
 */
abstract class ModuloServiceProvider extends ServiceProvider
{
    private const GRUPOS_DE_ROTAS = ['painel', 'membro'];

    /** Nome do módulo em minúsculas: prefixo dos logs, dos comandos e de `{nome}.rotinas` no container. */
    abstract protected function nome(): string;

    protected function varredura(): VarreduraDeModulo
    {
        $provider = new ReflectionClass(static::class);

        return new VarreduraDeModulo(dirname((string) $provider->getFileName()), $provider->getNamespaceName());
    }

    public function register(): void
    {
        $this->app->singleton("{$this->nome()}.rotinas", fn (): array => $this->varredura()->rotinas());
    }

    public function boot(): void
    {
        $varredura = $this->varredura();

        $this->loadMigrationsFrom($varredura->migrations());

        foreach (self::GRUPOS_DE_ROTAS as $grupo) {
            foreach ($varredura->rotas($grupo) as $arquivo) {
                Route::middleware($grupo)->prefix("api/v1/{$grupo}")->group($arquivo);
            }
        }

        foreach ($varredura->reacoes() as $reacao) {
            Event::listen($this->fatoDe($reacao), $reacao);
        }
    }

    /**
     * O fato que o ouvinte recebe: o tipo do primeiro parâmetro do `handle`.
     *
     * @param  class-string  $reacao
     * @return class-string
     */
    private function fatoDe(string $reacao): string
    {
        $parametro = method_exists($reacao, 'handle') ? ((new ReflectionMethod($reacao, 'handle'))->getParameters()[0] ?? null) : null;
        $tipo = $parametro?->getType();

        if (! $tipo instanceof ReflectionNamedType || ! class_exists($tipo->getName())) {
            throw new LogicException("{$reacao}::handle precisa receber o fato.");
        }

        return $tipo->getName();
    }
}
