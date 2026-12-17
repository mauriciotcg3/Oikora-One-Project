<?php

namespace App\Modules\Programacao\Domain;

use DateTimeImmutable;

/** Período de dias sem culto, com as duas pontas incluídas (RN-16). Datas em `AAAA-MM-DD`. */
final readonly class PeriodoSemCulto
{
    public const MAXIMO_DE_DIAS = 62;

    public function __construct(
        public string $inicio,
        public string $fim,
    ) {}

    public function dias(): int
    {
        return (int) (new DateTimeImmutable($this->inicio))->diff(new DateTimeImmutable($this->fim))->format('%r%a') + 1;
    }

    public function cabeNoLimite(): bool
    {
        return $this->dias() >= 1 && $this->dias() <= self::MAXIMO_DE_DIAS;
    }
}
