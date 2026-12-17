<?php

use App\Modules\Programacao\Domain\ProgramacaoFixa\Recorrencia;

/** Datas da programação fixa no mês (OIK-SPEC-0006 T-08; RN-17). Dia da semana: 0 = domingo. */
it('gera toda semana', function (): void {
    expect(Recorrencia::de([])->datas('2027-03', 0))->toBe(['2027-03-07', '2027-03-14', '2027-03-21', '2027-03-28'])
        ->and(Recorrencia::de([])->datas('2027-03', 1))->toBe(['2027-03-01', '2027-03-08', '2027-03-15', '2027-03-22', '2027-03-29'])
        ->and(Recorrencia::de([])->datas('2027-02', 6))->toBe(['2027-02-06', '2027-02-13', '2027-02-20', '2027-02-27']);
});

it('gera só as semanas escolhidas do mês', function (): void {
    expect(Recorrencia::de(['1', '3'])->datas('2027-03', 0))->toBe(['2027-03-07', '2027-03-21'])
        ->and(Recorrencia::de(['3', '1'])->datas('2027-03', 0))->toBe(['2027-03-07', '2027-03-21']);
});

it('pula a 5ª semana em mês que não a tem', function (): void {
    expect(Recorrencia::de(['5'])->datas('2027-03', 0))->toBe([])
        ->and(Recorrencia::de(['5'])->datas('2027-03', 1))->toBe(['2027-03-29']);
});

it('acha a última, seja a 4ª ou a 5ª, sem repetir a data', function (): void {
    expect(Recorrencia::de(['ultima'])->datas('2027-03', 0))->toBe(['2027-03-28'])
        ->and(Recorrencia::de(['ultima'])->datas('2027-03', 1))->toBe(['2027-03-29'])
        ->and(Recorrencia::de(['4', 'ultima'])->datas('2027-03', 0))->toBe(['2027-03-28'])
        ->and(Recorrencia::de(['4', 'ultima'])->datas('2027-03', 1))->toBe(['2027-03-22', '2027-03-29']);
});

it('guarda e lê de volta em forma de texto', function (array $semanas, string $texto): void {
    expect(Recorrencia::de($semanas)->texto())->toBe($texto)
        ->and(Recorrencia::doTexto($texto)->semanas)->toBe(Recorrencia::de($semanas)->semanas);
})->with([
    'toda semana' => [[], 'semanal'],
    'algumas' => [['ultima', '2', '2'], '2,ultima'],
]);

it('recusa semana que não existe', function (): void {
    Recorrencia::de(['6']);
})->throws(InvalidArgumentException::class);
