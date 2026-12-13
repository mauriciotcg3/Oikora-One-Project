<?php

use Tests\TestCase;

uses(TestCase::class);

/**
 * Direção entre Programação, Escalas e os demais (OIK-ADR-0018 §3; MOD-002): Escalas lê a Programação pelo
 * Contract, a Programação não conhece Escalas, e ninguém entra em Escalas a não ser pelo Contract.
 */
const DEPENDENCIAS_PERMITIDAS = [
    'Escalas' => ['Programacao', 'Pessoas', 'Organizacao', 'Avisos', 'Auditoria', 'Autorizacao', 'Identidade'],
    'Programacao' => ['Organizacao', 'Avisos', 'Auditoria', 'Autorizacao', 'Identidade'],
];

/** Linguagem que Autorização, Auditoria e Avisos publicam para todas as Actions (FronteirasDeModuloTest). */
const PUBLICADO_FORA_DE_CONTRACTS = [
    'Autorizacao\\Domain\\Permissao', 'Autorizacao\\Domain\\EscopoTipo', 'Autorizacao\\Application\\RequerPermissao',
    'Auditoria\\Application\\Auditoria', 'Auditoria\\Application\\AuditaCom', 'Auditoria\\Domain\\EventoAuditoria',
    'Avisos\\Domain\\TipoAviso',
];

/** @return list<string> dependências proibidas do código de `$modulo` */
function dependenciasProibidas(string $modulo, string $codigo): array
{
    preg_match_all('/App\\\\Modules\\\\(\w+)\\\\([\w\\\\]+)/', $codigo, $usos, PREG_SET_ORDER);
    $proibidas = [];

    foreach ($usos as [$classe, $outro, $resto]) {
        if ($outro === $modulo) {
            continue;
        }

        $publicado = str_starts_with($resto, 'Contracts\\') || in_array("{$outro}\\{$resto}", PUBLICADO_FORA_DE_CONTRACTS, true);
        $direcao = isset(DEPENDENCIAS_PERMITIDAS[$modulo]) ? in_array($outro, DEPENDENCIAS_PERMITIDAS[$modulo], true) : true;

        // Os outros módulos têm as próprias regras (FronteirasDeModuloTest); aqui só o que toca os novos.
        $interessa = isset(DEPENDENCIAS_PERMITIDAS[$modulo]) || isset(DEPENDENCIAS_PERMITIDAS[$outro]);

        if ($interessa && ! ($publicado && $direcao)) {
            $proibidas[] = $classe;
        }
    }

    return $proibidas;
}

it('mantém a direção entre Programação, Escalas e os demais módulos', function (): void {
    expect(app_path('Modules/Escalas'))->toBeDirectory()
        ->and(app_path('Modules/Programacao'))->toBeDirectory();

    $violacoes = [];
    foreach (glob(app_path('Modules/*'), GLOB_ONLYDIR) ?: [] as $pasta) {
        $arquivos = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($pasta, FilesystemIterator::SKIP_DOTS));
        foreach ($arquivos as $arquivo) {
            if ($arquivo->getExtension() === 'php') {
                foreach (dependenciasProibidas(basename($pasta), (string) file_get_contents($arquivo->getPathname())) as $classe) {
                    $violacoes[] = basename($pasta).': '.$arquivo->getBasename()." usa {$classe}";
                }
            }
        }
    }

    expect($violacoes)->toBe([]);
});

it('reconhece o que é permitido e o que é proibido', function (string $modulo, string $classe, bool $permitido): void {
    expect(dependenciasProibidas($modulo, "use {$classe};"))->toBe($permitido ? [] : [$classe]);
})->with([
    'Escalas lê cultos pelo Contract' => ['Escalas', 'App\Modules\Programacao\Contracts\Cultos', true],
    'Escalas audita' => ['Escalas', 'App\Modules\Auditoria\Domain\EventoAuditoria', true],
    'Escalas não usa o Domain da Programação' => ['Escalas', 'App\Modules\Programacao\Domain\Culto', false],
    'Escalas não usa Jornadas' => ['Escalas', 'App\Modules\Jornadas\Contracts\Rascunhos', false],
    'Programação não conhece Escalas' => ['Programacao', 'App\Modules\Escalas\Contracts\LiderancaDeMinisterio', false],
    'Programação não usa Pessoas' => ['Programacao', 'App\Modules\Pessoas\Contracts\ContatosDaPessoa', false],
    'Identidade lê a liderança pelo Contract' => ['Identidade', 'App\Modules\Escalas\Contracts\LiderancaDeMinisterio', true],
    'ninguém entra em Escalas por fora do Contract' => ['Identidade', 'App\Modules\Escalas\Domain\Ministerio', false],
]);
