<?php

namespace App\Modules\Programacao\Application\ProgramacaoFixa;

use App\Modules\Programacao\Domain\ProgramacaoFixa\SituacaoDaPrevia;

/** Uma data da programação fixa no mês e o que a geração faz com ela. */
final readonly class CultoPrevisto
{
    public function __construct(
        public ProgramacaoFixa $programacao,
        public string $data,
        public SituacaoDaPrevia $situacao,
    ) {}
}
