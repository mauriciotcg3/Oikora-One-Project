<?php

namespace App\Modules\Programacao\Contracts;

/** Culto, reunião ou evento da igreja, como os outros módulos o veem. */
final readonly class Culto
{
    /**
     * @param  string  $tipo  `culto`, `reuniao`, `evento` ou `especial`
     * @param  string  $data  `AAAA-MM-DD`, no fuso da organização
     * @param  string  $inicio  `HH:MM`
     * @param  string|null  $fim  `HH:MM`, sempre depois do início; null quando não foi informado
     */
    public function __construct(
        public int $id,
        public string $uuid,
        public int $igrejaId,
        public string $titulo,
        public string $tipo,
        public string $data,
        public string $inicio,
        public ?string $fim,
        public ?string $recado,
        public bool $cancelado,
    ) {}

    public function mudouDeHorario(self $antes): bool
    {
        return [$this->data, $this->inicio, $this->fim] !== [$antes->data, $antes->inicio, $antes->fim];
    }
}
