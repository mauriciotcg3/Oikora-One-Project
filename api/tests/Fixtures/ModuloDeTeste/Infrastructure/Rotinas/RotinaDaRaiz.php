<?php

namespace Tests\Fixtures\ModuloDeTeste\Infrastructure\Rotinas;

use App\Shared\Rotinas\Rotina;
use Carbon\CarbonImmutable;

final class RotinaDaRaiz implements Rotina
{
    public function executar(int $organizacaoId, CarbonImmutable $agora): void {}
}
