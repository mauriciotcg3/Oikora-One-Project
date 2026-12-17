<?php

namespace App\Modules\Programacao\Domain;

use DateTimeImmutable;

/**
 * Feriados nacionais calculados aqui, sem tabela nem serviço externo (OIK-ADR-0018 §1): os fixos e os que
 * dependem da Páscoa. Só informam a agenda; não impedem culto.
 */
final class Feriados
{
    private const FIXOS = [
        '01-01' => 'Confraternização Universal',
        '04-21' => 'Tiradentes',
        '05-01' => 'Dia do Trabalho',
        '09-07' => 'Independência do Brasil',
        '10-12' => 'Nossa Senhora Aparecida',
        '11-02' => 'Finados',
        '11-15' => 'Proclamação da República',
        '11-20' => 'Dia da Consciência Negra',
        '12-25' => 'Natal',
    ];

    /** Dias a partir da Páscoa. */
    private const MOVEIS = [
        -48 => 'Carnaval',
        -47 => 'Carnaval',
        -2 => 'Sexta-feira Santa',
        0 => 'Páscoa',
        60 => 'Corpus Christi',
    ];

    /** @return list<array{data: string, nome: string}> em ordem de data */
    public static function doAno(int $ano): array
    {
        $feriados = [];
        foreach (self::FIXOS as $dia => $nome) {
            $feriados[] = ['data' => sprintf('%04d-%s', $ano, $dia), 'nome' => $nome];
        }

        $pascoa = self::pascoa($ano);
        foreach (self::MOVEIS as $distancia => $nome) {
            $feriados[] = ['data' => $pascoa->modify("{$distancia} days")->format('Y-m-d'), 'nome' => $nome];
        }

        usort($feriados, static fn (array $a, array $b): int => $a['data'] <=> $b['data']);

        return $feriados;
    }

    /** @return list<array{data: string, nome: string}> feriados do mês `AAAA-MM` */
    public static function doMes(string $mes): array
    {
        return array_values(array_filter(
            self::doAno((int) substr($mes, 0, 4)),
            static fn (array $feriado): bool => str_starts_with($feriado['data'], $mes),
        ));
    }

    /** Páscoa do calendário gregoriano (algoritmo de Meeus, Jones e Butcher). */
    private static function pascoa(int $ano): DateTimeImmutable
    {
        $a = $ano % 19;
        $b = intdiv($ano, 100);
        $c = $ano % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $g = intdiv(8 * $b + 13, 25);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $n = $h + $l - 7 * $m + 114;

        return new DateTimeImmutable(sprintf('%04d-%02d-%02d', $ano, intdiv($n, 31), $n % 31 + 1));
    }
}
