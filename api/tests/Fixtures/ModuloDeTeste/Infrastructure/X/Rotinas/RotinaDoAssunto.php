<?php

namespace Tests\Fixtures\ModuloDeTeste\Infrastructure\X\Rotinas;

use App\Shared\Rotinas\Rotina;
use Carbon\CarbonImmutable;

final class RotinaDoAssunto implements Rotina
{
    public function executar(int $organizacaoId, CarbonImmutable $agora): void {}
}
