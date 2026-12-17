<?php

namespace App\Modules\Escalas\Presentation\Estrutura;

use App\Modules\Escalas\Application\Estrutura\Ministerios\Ministerio;
use App\Modules\Escalas\Application\Estrutura\Ministerios\Ministerios;
use App\Modules\Identidade\Contracts\AcessoDeMembro;
use App\Modules\Identidade\Contracts\MembroDaSessao;
use RuntimeException;

/** Ministério e membro das rotas do líder, já conferidos por `AutorizarLideranca` antes do controller. */
final readonly class MinisterioDoLider
{
    public function __construct(
        private Ministerios $ministerios,
        private AcessoDeMembro $membros,
    ) {}

    public function ministerio(string $uuid): Ministerio
    {
        return $this->ministerios->porUuid($uuid) ?? throw new RuntimeException('escalas.rota_sem_lideranca');
    }

    public function membro(): MembroDaSessao
    {
        return $this->membros->daSessao() ?? throw new RuntimeException('escalas.rota_sem_lideranca');
    }
}
