<?php

namespace Tests\Fixtures\ModuloDeTeste\Application\X\Reacoes;

use Tests\Fixtures\ModuloDeTeste\Application\X\FatoDeTeste;

final class ContarFato
{
    public function handle(FatoDeTeste $fato): void
    {
        $fato->reacoes++;
    }
}
