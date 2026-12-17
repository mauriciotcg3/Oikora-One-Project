<?php

namespace App\Modules\Escalas\Application\Estrutura\Membros;

/** Participação vigente de uma Pessoa no ministério. */
final readonly class Membro
{
    public function __construct(
        public int $id,
        public string $uuid,
        public int $ministerioId,
        public int $pessoaId,
    ) {}
}
