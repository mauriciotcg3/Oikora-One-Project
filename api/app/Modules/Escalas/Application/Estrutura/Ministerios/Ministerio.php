<?php

namespace App\Modules\Escalas\Application\Estrutura\Ministerios;

final readonly class Ministerio
{
    public function __construct(
        public int $id,
        public string $uuid,
        public int $igrejaId,
        public ?int $paiId,
        public string $nome,
        public ?string $descricao,
        public ?string $cor,
        public bool $trocaAprovacao,
        public bool $usaRepertorio,
        public bool $ativo,
    ) {}
}
