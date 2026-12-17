<?php

namespace App\Modules\Escalas\Application\Estrutura\Funcoes;

/** O que se faz no ministério e quantas pessoas cada culto pede (P2 FR-010). */
final readonly class Funcao
{
    public function __construct(
        public int $id,
        public string $uuid,
        public DadosDaFuncao $dados,
    ) {}
}
