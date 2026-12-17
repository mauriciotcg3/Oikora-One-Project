<?php

namespace App\Modules\Programacao\Application\DiasBloqueados;

/** Período sem culto de uma igreja, ou de todas quando `igrejaId` é null. */
final readonly class Bloqueio
{
    public function __construct(
        public int $id,
        public string $uuid,
        public ?int $igrejaId,
        public string $inicio,
        public string $fim,
        public string $motivo,
    ) {}
}
