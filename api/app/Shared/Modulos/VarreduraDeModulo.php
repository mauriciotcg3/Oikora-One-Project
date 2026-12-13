<?php

namespace App\Shared\Modulos;

use App\Shared\Rotinas\Rotina;

/**
 * Descobre, pela pasta, o que um módulo registra: rotas, ouvintes e rotinas. Assim uma task nova só cria
 * arquivos e não disputa o provider (OIK-SPEC-0006, plan.md §1).
 */
final readonly class VarreduraDeModulo
{
    public function __construct(
        private string $pasta,
        private string $namespace,
    ) {}

    /** @return list<string> arquivos `rotas-{grupo}*.php`, em Presentation ou numa pasta de assunto */
    public function rotas(string $grupo): array
    {
        return $this->arquivos("Presentation/rotas-{$grupo}*.php", "Presentation/*/rotas-{$grupo}*.php");
    }

    /** @return list<class-string> */
    public function reacoes(): array
    {
        return $this->classes('Application/*/Reacoes/*.php');
    }

    /** @return list<class-string<Rotina>> */
    public function rotinas(): array
    {
        $rotinas = [];
        foreach ($this->classes('Infrastructure/Rotinas/*.php', 'Infrastructure/*/Rotinas/*.php') as $classe) {
            if (is_subclass_of($classe, Rotina::class)) {
                $rotinas[] = $classe;
            }
        }

        return $rotinas;
    }

    public function migrations(): string
    {
        return $this->pasta.'/Infrastructure/Database/Migrations';
    }

    /** @return list<class-string> */
    private function classes(string ...$padroes): array
    {
        $classes = [];
        foreach ($this->arquivos(...$padroes) as $arquivo) {
            $relativo = substr($arquivo, strlen($this->pasta) + 1, -strlen('.php'));
            $classe = $this->namespace.'\\'.str_replace('/', '\\', $relativo);
            if (class_exists($classe)) {
                $classes[] = $classe;
            }
        }

        return $classes;
    }

    /** @return list<string> */
    private function arquivos(string ...$padroes): array
    {
        // Sem GLOB_BRACE: a imagem usa Alpine (musl), que não o tem.
        $arquivos = [];
        foreach ($padroes as $padrao) {
            $arquivos = [...$arquivos, ...(glob("{$this->pasta}/{$padrao}") ?: [])];
        }

        return $arquivos;
    }
}
