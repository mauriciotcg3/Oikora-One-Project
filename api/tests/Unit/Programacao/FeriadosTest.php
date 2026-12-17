<?php

use App\Modules\Programacao\Domain\Feriados;
use App\Modules\Programacao\Domain\PeriodoSemCulto;

/** Feriados nacionais calculados, fixos e móveis (OIK-SPEC-0006 T-06; OIK-ADR-0018 §1). */
function datasDoFeriado(int $ano, string $nome): array
{
    return array_column(array_filter(Feriados::doAno($ano), fn (array $f): bool => $f['nome'] === $nome), 'data');
}

it('calcula os feriados móveis de 2027 a partir da Páscoa', function (): void {
    expect(datasDoFeriado(2027, 'Páscoa'))->toBe(['2027-03-28'])
        ->and(datasDoFeriado(2027, 'Sexta-feira Santa'))->toBe(['2027-03-26'])
        ->and(datasDoFeriado(2027, 'Carnaval'))->toBe(['2027-02-08', '2027-02-09'])
        ->and(datasDoFeriado(2027, 'Corpus Christi'))->toBe(['2027-05-27']);
});

it('acerta a Páscoa em anos conhecidos', function (int $ano, string $data): void {
    expect(datasDoFeriado($ano, 'Páscoa'))->toBe([$data]);
})->with([[2000, '2000-04-23'], [2008, '2008-03-23'], [2024, '2024-03-31'], [2025, '2025-04-20'], [2026, '2026-04-05'], [2038, '2038-04-25']]);

it('traz os feriados fixos em ordem de data', function (): void {
    $datas = array_column(Feriados::doAno(2027), 'data');
    $ordenadas = $datas;
    sort($ordenadas);

    expect($datas)->toBe($ordenadas)
        ->toContain('2027-01-01', '2027-04-21', '2027-05-01', '2027-09-07', '2027-10-12', '2027-11-02', '2027-11-15', '2027-11-20', '2027-12-25');
});

it('separa os feriados de um mês', function (): void {
    expect(Feriados::doMes('2027-03'))->toBe([
        ['data' => '2027-03-26', 'nome' => 'Sexta-feira Santa'],
        ['data' => '2027-03-28', 'nome' => 'Páscoa'],
    ])->and(Feriados::doMes('2027-08'))->toBe([]);
});

it('conta os dias do período sem culto com as duas pontas, até 62', function (string $inicio, string $fim, int $dias, bool $cabe): void {
    $periodo = new PeriodoSemCulto($inicio, $fim);

    expect($periodo->dias())->toBe($dias)->and($periodo->cabeNoLimite())->toBe($cabe);
})->with([
    'um dia' => ['2027-07-01', '2027-07-01', 1, true],
    'julho e agosto' => ['2027-07-01', '2027-08-31', 62, true],
    'um dia a mais' => ['2027-07-01', '2027-09-01', 63, false],
]);
