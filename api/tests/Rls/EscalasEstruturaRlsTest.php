<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/** Isolamento da estrutura das Escalas e as regras que o banco garante (OIK-SPEC-0006 T-07; OIK-ADR-0002). */
beforeEach(function (): void {
    $this->orgA = criarOrganizacao('A');
    $this->orgB = criarOrganizacao('B');
    $this->igreja = criarIgreja($this->orgA);
    $this->pessoa = criarPessoa($this->orgA, $this->igreja);
    $this->ministerio = criarMinisterio($this->orgA, $this->igreja, 'Mídia');
    $this->cargo = criarCargo($this->orgA, $this->ministerio, pessoaId: $this->pessoa);
    criarMembroDoMinisterio($this->orgA, $this->ministerio, $this->pessoa);
});

it('mostra a estrutura só na organização dela', function (string $tabela): void {
    $contar = fn (int $org): int => noContexto($org, null, fn (): int => DB::table($tabela)->count());

    expect($contar($this->orgA))->toBe(1)->and($contar($this->orgB))->toBe(0)
        ->and(noContexto($this->orgB, null, fn (): int => DB::table($tabela)->delete()))->toBe(0);
})->with(['ministerios', 'cargos_ministerio', 'ocupacoes_cargo', 'membros_ministerio']);

it('não liga igreja, ministério ou Pessoa de outra organização', function (string $caso): void {
    $inserir = fn (): int => match ($caso) {
        'igreja' => criarMinisterio($this->orgB, $this->igreja, 'X'),
        'cargo' => criarCargo($this->orgB, $this->ministerio),
        'membro' => criarMembroDoMinisterio($this->orgB, $this->ministerio, $this->pessoa),
    };

    expect($inserir)->toThrow(QueryException::class, 'foreign key');
})->with(['igreja', 'cargo', 'membro']);

it('recusa no banco sub-ministério de sub-ministério', function (): void {
    $filho = criarMinisterio($this->orgA, $this->igreja, 'Projeção', ['ministerio_pai_id' => $this->ministerio]);

    expect(fn (): int => criarMinisterio($this->orgA, $this->igreja, 'Slides', ['ministerio_pai_id' => $filho]))
        ->toThrow(QueryException::class, 'ministerios_pai_de_um_nivel');
});

it('recusa no banco dar pai a quem já tem sub-ministérios', function (): void {
    criarMinisterio($this->orgA, $this->igreja, 'Projeção', ['ministerio_pai_id' => $this->ministerio]);
    $outro = criarMinisterio($this->orgA, $this->igreja, 'Banda');

    expect(fn (): int => DB::connection('pgsql_dono')->table('ministerios')->where('id', $this->ministerio)->update(['ministerio_pai_id' => $outro]))
        ->toThrow(QueryException::class, 'ministerios_pai_de_um_nivel');
});

it('recusa no banco nome repetido, dois ocupantes e membro repetido', function (string $indice): void {
    $inserir = fn (): int => match ($indice) {
        'ministerios_nome_unico' => criarMinisterio($this->orgA, $this->igreja, 'MÍDIA'),
        'ocupacoes_cargo_vigente_unica' => inserirComoDono('ocupacoes_cargo', [
            'organizacao_id' => $this->orgA, 'cargo_id' => $this->cargo, 'pessoa_id' => $this->pessoa, 'desde' => now(),
        ]),
        'membros_ministerio_vigente_unico' => criarMembroDoMinisterio($this->orgA, $this->ministerio, $this->pessoa),
    };

    expect($inserir)->toThrow(QueryException::class, $indice);
})->with(['ministerios_nome_unico', 'ocupacoes_cargo_vigente_unica', 'membros_ministerio_vigente_unico']);

it('isola delegações, funções, habilidades e regras de serviço', function (): void {
    criarDelegacao($this->orgA, $this->ministerio, $this->pessoa);
    $funcao = inserirComoDono('funcoes_ministerio', ['organizacao_id' => $this->orgA, 'ministerio_id' => $this->ministerio, 'nome' => 'Som', 'ordem' => 1]);
    $membro = (int) DB::connection('pgsql_dono')->table('membros_ministerio')->value('id');
    inserirComoDono('habilidades', ['organizacao_id' => $this->orgA, 'membro_ministerio_id' => $membro, 'funcao_id' => $funcao, 'nivel' => 'apta']);
    inserirComoDono('regras_servico', ['organizacao_id' => $this->orgA, 'pessoa_id' => $this->pessoa, 'max_mes' => 2]);

    foreach (['delegacoes_escala', 'funcoes_ministerio', 'habilidades', 'regras_servico'] as $tabela) {
        $contar = fn (int $org): int => noContexto($org, null, fn (): int => DB::table($tabela)->count());
        expect($contar($this->orgA))->toBe(1)->and($contar($this->orgB))->toBe(0)
            ->and(noContexto($this->orgB, null, fn (): int => DB::table($tabela)->delete()))->toBe(0);
    }
    expect(fn () => criarDelegacao($this->orgB, $this->ministerio, $this->pessoa))->toThrow(QueryException::class, 'foreign key')
        ->and(fn () => inserirComoDono('habilidades', ['organizacao_id' => $this->orgB, 'membro_ministerio_id' => $membro, 'funcao_id' => $funcao, 'nivel' => 'apta']))->toThrow(QueryException::class, 'foreign key')
        ->and(fn () => criarDelegacao($this->orgA, $this->ministerio, $this->pessoa))->toThrow(QueryException::class, 'delegacoes_escala_vigente_unica');
});

it('apagar a ficha de quem concedeu ou do par mantém a delegação e a regra', function (): void {
    $outra = criarPessoa($this->orgA, $this->igreja);
    $delegacao = criarDelegacao($this->orgA, $this->ministerio, $this->pessoa);
    $regra = inserirComoDono('regras_servico', ['organizacao_id' => $this->orgA, 'pessoa_id' => $this->pessoa, 'par_pessoa_id' => $outra]);
    $dono = DB::connection('pgsql_dono');
    $dono->table('delegacoes_escala')->where('id', $delegacao)->update(['concedida_por_id' => $outra]);

    $dono->table('pessoas')->where('id', $outra)->delete();

    expect($dono->table('delegacoes_escala')->where('id', $delegacao)->first(['organizacao_id', 'concedida_por_id']))->toEqual((object) ['organizacao_id' => $this->orgA, 'concedida_por_id' => null])
        ->and($dono->table('regras_servico')->where('id', $regra)->first(['organizacao_id', 'par_pessoa_id']))->toEqual((object) ['organizacao_id' => $this->orgA, 'par_pessoa_id' => null]);
});
