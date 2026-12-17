<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Isolamento da Programação (OIK-SPEC-0006 T-06; OIK-ADR-0002). */
beforeEach(function (): void {
    $this->orgA = criarOrganizacao('A');
    $this->orgB = criarOrganizacao('B');
    $this->igrejaDeB = criarIgreja($this->orgB);
    $this->linhas = [
        'cultos' => ['titulo' => 'Culto', 'tipo' => 'culto', 'data' => '2027-03-07', 'inicio' => '18:00'],
        'dias_bloqueados' => ['inicio' => '2027-03-01', 'fim' => '2027-03-02', 'motivo' => 'Retiro'],
    ];
});

it('mostra cultos e bloqueios só na organização deles', function (string $tabela): void {
    $id = inserirComoDono($tabela, ['organizacao_id' => $this->orgA, 'igreja_id' => criarIgreja($this->orgA), ...$this->linhas[$tabela]]);
    $ids = fn (int $org): array => noContexto($org, null, fn (): array => DB::table($tabela)->pluck('id')->all());

    expect($ids($this->orgA))->toBe([$id])
        ->and($ids($this->orgB))->toBe([])
        ->and(noContexto($this->orgB, null, fn (): int => DB::table($tabela)->where('id', $id)->delete()))->toBe(0);
})->with(['cultos', 'dias_bloqueados']);

it('não aceita igreja de outra organização', function (string $tabela): void {
    inserirComoDono($tabela, ['organizacao_id' => $this->orgA, 'igreja_id' => $this->igrejaDeB, ...$this->linhas[$tabela]]);
})->with(['cultos', 'dias_bloqueados'])->throws(QueryException::class, 'foreign key');

it('não grava bloqueio geral em outra organização', function (): void {
    noContexto($this->orgA, null, fn () => DB::table('dias_bloqueados')->insert([
        'uuid' => (string) Str::uuid(), 'organizacao_id' => $this->orgB, 'igreja_id' => null, ...$this->linhas['dias_bloqueados'],
    ]));
})->throws(QueryException::class, 'row-level security');

it('isola a programação fixa e o que ela gerou', function (): void {
    $programacao = fn (int $org, int $igreja): int => inserirComoDono('programacoes_fixas', [
        'organizacao_id' => $org, 'igreja_id' => $igreja, 'titulo' => 'Culto', 'tipo' => 'culto',
        'dia_semana' => 0, 'inicio' => '18:00', 'recorrencia' => 'semanal',
    ]);
    $geracao = fn (int $org, int $id): int => inserirComoDono('programacao_geracoes', [
        'organizacao_id' => $org, 'programacao_id' => $id, 'mes' => '2027-03-01', 'executada_em' => now(),
    ]);
    $deA = $programacao($this->orgA, criarIgreja($this->orgA));
    $geradaDeA = $geracao($this->orgA, $deA);
    $ids = fn (int $org, string $tabela): array => noContexto($org, null, fn (): array => DB::table($tabela)->pluck('id')->all());

    expect($ids($this->orgA, 'programacoes_fixas'))->toBe([$deA])
        ->and($ids($this->orgA, 'programacao_geracoes'))->toBe([$geradaDeA])
        ->and($ids($this->orgB, 'programacoes_fixas'))->toBe([])
        ->and($ids($this->orgB, 'programacao_geracoes'))->toBe([])
        ->and(fn () => $programacao($this->orgA, $this->igrejaDeB))->toThrow(QueryException::class, 'foreign key');
});
