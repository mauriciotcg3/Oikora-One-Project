<?php

namespace App\Modules\Programacao\Domain\ProgramacaoFixa;

use DateTimeImmutable;
use InvalidArgumentException;

/** Em que semanas do mês a programação fixa acontece: todas, ou só algumas (RN-17). */
final readonly class Recorrencia
{
    public const ULTIMA = 'ultima';

    public const SEMANAS = ['1', '2', '3', '4', '5', self::ULTIMA];

    private const SEMANAL = 'semanal';

    /** @param  list<string>  $semanas  vazia: toda semana */
    private function __construct(public array $semanas) {}

    /** @param  array<string>  $semanas  de `SEMANAS`; vazia é toda semana */
    public static function de(array $semanas): self
    {
        if (array_diff($semanas, self::SEMANAS) !== []) {
            throw new InvalidArgumentException('programacao.semana_invalida');
        }

        return new self(array_values(array_intersect(self::SEMANAS, $semanas)));
    }

    /** Lê o que `texto()` gravou: `semanal` ou as semanas separadas por vírgula. */
    public static function doTexto(string $texto): self
    {
        return self::de($texto === self::SEMANAL ? [] : explode(',', $texto));
    }

    public function texto(): string
    {
        return $this->semanas === [] ? self::SEMANAL : implode(',', $this->semanas);
    }

    /**
     * Datas do mês `AAAA-MM`, em ordem. A 5ª semana só existe em alguns meses.
     *
     * @param  int  $diaDaSemana  0 (domingo) a 6 (sábado)
     * @return list<string> `AAAA-MM-DD`
     */
    public function datas(string $mes, int $diaDaSemana): array
    {
        $primeiro = new DateTimeImmutable("{$mes}-01");
        $diasNoMes = (int) $primeiro->format('t');
        $datas = [];

        for ($dia = 1 + ($diaDaSemana - (int) $primeiro->format('w') + 7) % 7; $dia <= $diasNoMes; $dia += 7) {
            $semana = (string) intdiv($dia + 6, 7);
            $ultima = $dia + 7 > $diasNoMes;

            if ($this->semanas === [] || in_array($semana, $this->semanas, true) || ($ultima && in_array(self::ULTIMA, $this->semanas, true))) {
                $datas[] = sprintf('%s-%02d', $mes, $dia);
            }
        }

        return $datas;
    }
}
