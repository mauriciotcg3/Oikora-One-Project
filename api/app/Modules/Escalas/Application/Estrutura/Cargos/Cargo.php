<?php

namespace App\Modules\Escalas\Application\Estrutura\Cargos;

/** Cargo do ministério e quem o ocupa agora. Com `lideranca`, o ocupante lidera o ministério (RN-03). */
final readonly class Cargo
{
    public function __construct(
        public int $id,
        public string $uuid,
        public int $ministerioId,
        public string $nome,
        public bool $lideranca,
        public ?int $ocupanteId,
    ) {}
}
