<?php

namespace App\Modules\Escalas\Application\Estrutura\Delegacoes;

use Carbon\CarbonImmutable;

/** Permissão vigente de "criar escala" de uma Pessoa em um ministério (RN-05). */
final readonly class Delegacao
{
    public function __construct(
        public int $id,
        public string $uuid,
        public int $ministerioId,
        public int $pessoaId,
        public CarbonImmutable $concedidaEm,
    ) {}
}
