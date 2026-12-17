<?php

namespace App\Modules\Programacao\Application\Cultos;

use App\Modules\Programacao\Domain\TipoCulto;

final readonly class DadosDoCulto
{
    public function __construct(
        public string $titulo,
        public TipoCulto $tipo,
        public string $data,
        public string $inicio,
        public ?string $fim,
        public ?string $recado,
    ) {}
}
