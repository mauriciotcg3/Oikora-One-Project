<?php

namespace App\Modules\Escalas\Application\Estrutura\Ministerios;

final readonly class DadosDoMinisterio
{
    /**
     * @param  string|null  $cor  `#rrggbb`, em minúsculas
     * @param  bool|null  $ativo  null: continua como está
     */
    public function __construct(
        public string $nome,
        public ?string $descricao,
        public ?string $cor,
        public ?string $paiUuid,
        public bool $trocaAprovacao,
        public bool $usaRepertorio,
        public ?bool $ativo = null,
    ) {}
}
