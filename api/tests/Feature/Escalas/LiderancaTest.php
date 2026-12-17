<?php

use App\Modules\Escalas\Contracts\LiderancaDeMinisterio;
use App\Modules\Escalas\Presentation\AutorizarLideranca;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;

/** Contract de liderança e middleware das rotas do líder (OIK-SPEC-0006 T-07; OIK-ADR-0017 §2; RN-03). */
beforeEach(function (): void {
    Route::middleware('membro')->get('api/v1/membro/teste/lideranca', function (LiderancaDeMinisterio $lideranca): JsonResponse {
        $liderados = $lideranca->ministeriosLiderados();

        return new JsonResponse([
            'liderados' => array_values($liderados),
            'pode_montar' => array_values($lideranca->ministeriosQuePodeMontar()),
            'lidera' => array_filter(array_keys($liderados), $lideranca->lidera(...)) === array_keys($liderados),
            'lidera_outro' => $lideranca->lidera(999999) || $lideranca->podeMontar(999999),
        ]);
    });
    foreach (['lidera', 'monta'] as $capacidade) {
        Route::middleware(['membro', AutorizarLideranca::class.":{$capacidade}"])
            ->get("api/v1/membro/teste/{$capacidade}/{ministerio}", fn (): JsonResponse => new JsonResponse(['ok' => true]));
    }
    Route::middleware(AutorizarLideranca::class.':lidera')->get('api/v1/teste/sem-pessoa/{ministerio}', fn (): JsonResponse => new JsonResponse);

    $this->org = criarOrganizacao('Igreja Central');
    $this->sede = criarIgreja($this->org, 'Sede');
    $this->midia = criarMinisterio($this->org, $this->sede, 'Mídia');
    foreach (['projecao' => 'Projeção', 'iluminacao' => 'Iluminação', 'audiovisual' => 'Audiovisual'] as $chave => $nome) {
        $this->{$chave} = criarMinisterio($this->org, $this->sede, $nome, ['ministerio_pai_id' => $this->midia]);
    }
    $this->banda = criarMinisterio($this->org, $this->sede, 'Banda');
    $this->pessoa = criarPessoa($this->org, $this->sede, ['nome' => 'Paulo']);
    $this->acesso = criarAcesso($this->org, criarContaVerificada(), $this->pessoa);
    logarNaConta();
});

/** @param  list<int>  $ministerios */
function esperarLiderados(array $ministerios): void
{
    $uuids = array_map(fn (int $id): string => uuidDe('ministerios', $id), $ministerios);
    $resposta = test()->getJson('/api/v1/membro/teste/lideranca')->assertOk()->assertJsonPath('lidera', true)->assertJsonPath('lidera_outro', false);

    expect($resposta->json('liderados'))->toEqualCanonicalizing($uuids)
        ->and($resposta->json('pode_montar'))->toEqualCanonicalizing($uuids);
}

function pedirComoLider(int $ministerioId, string $capacidade = 'lidera'): TestResponse
{
    return test()->getJson("/api/v1/membro/teste/{$capacidade}/".uuidDe('ministerios', $ministerioId));
}

it('lidera o ministério do cargo e os sub-ministérios dele', function (): void {
    criarCargo($this->org, $this->midia, pessoaId: $this->pessoa);

    esperarLiderados([$this->midia, $this->projecao, $this->iluminacao, $this->audiovisual]);
    pedirComoLider($this->projecao)->assertOk();
    pedirComoLider($this->projecao, 'monta')->assertOk();
    pedirComoLider($this->banda)->assertForbidden();
});

it('quem lidera a Iluminação não lidera a Projeção nem a Mídia', function (): void {
    criarCargo($this->org, $this->iluminacao, pessoaId: $this->pessoa);

    esperarLiderados([$this->iluminacao]);
    pedirComoLider($this->iluminacao)->assertOk();
    pedirComoLider($this->projecao)->assertForbidden()->assertJsonPath('codigo', 'nao_lidera');
    pedirComoLider($this->midia)->assertForbidden();
});

it('Paulo, líder da Mídia e membro da Banda, lidera só a Mídia', function (): void {
    criarCargo($this->org, $this->midia, pessoaId: $this->pessoa);
    criarMembroDoMinisterio($this->org, $this->banda, $this->pessoa);
    criarCargo($this->org, $this->banda, 'Baterista chefe', false, $this->pessoa);

    esperarLiderados([$this->midia, $this->projecao, $this->iluminacao, $this->audiovisual]);
    pedirComoLider($this->banda)->assertForbidden();
});

it('perde a liderança no pedido seguinte ao fim da ocupação', function (): void {
    $cargo = criarCargo($this->org, $this->midia, pessoaId: $this->pessoa);
    pedirComoLider($this->midia)->assertOk();

    DB::connection('pgsql_dono')->table('ocupacoes_cargo')->where('cargo_id', $cargo)->update(['ate' => now()]);

    esperarLiderados([]);
    pedirComoLider($this->midia)->assertForbidden()->assertJsonPath('codigo', 'nao_lidera');
});

it('perde a liderança no pedido seguinte à revogação do acesso', function (): void {
    criarCargo($this->org, $this->midia, pessoaId: $this->pessoa);
    pedirComoLider($this->midia)->assertOk();

    DB::connection('pgsql_dono')->table('acessos')->where('id', $this->acesso)->update(['estado' => 'revogado', 'revogado_em' => now()]);

    pedirComoLider($this->midia)->assertForbidden();
});

it('não lidera ministério desativado', function (): void {
    criarCargo($this->org, $this->midia, pessoaId: $this->pessoa);
    DB::connection('pgsql_dono')->table('ministerios')->where('id', $this->projecao)->update(['ativo' => false]);

    esperarLiderados([$this->midia, $this->iluminacao, $this->audiovisual]);
});

it('registra a negação com o motivo, sem dado pessoal', function (string $capacidade, ?string $cargoEm, string $motivo): void {
    if ($cargoEm !== null) {
        criarCargo($this->org, $this->{$cargoEm}, pessoaId: $this->pessoa);
    }
    capturarLog();

    pedirComoLider($this->projecao, $capacidade)->assertForbidden()->assertJsonPath('codigo', 'nao_lidera');

    $contexto = collect(linhasDoLog())->firstWhere('mensagem', 'escalas.lideranca.denied')['contexto'];
    expect($contexto['motivo'])->toBe($motivo)
        ->and($contexto['entity_id'])->toBe(uuidDe('ministerios', $this->projecao))
        ->and($contexto['capacidade'])->toBe($capacidade)
        ->and(conteudoDoLog())->not->toContain('Paulo');
})->with([
    'sem cargo' => ['lidera', null, 'nao_lider'],
    'sem delegação' => ['monta', null, 'delegacao_ausente'],
    'líder de outro' => ['lidera', 'banda', 'fora_da_hierarquia'],
]);

it('nega sem Pessoa ligada à sessão', function (): void {
    criarCargo($this->org, $this->midia, pessoaId: $this->pessoa);
    novoNavegador();
    capturarLog();

    $this->getJson('/api/v1/teste/sem-pessoa/'.uuidDe('ministerios', $this->midia))->assertForbidden()->assertJsonPath('codigo', 'nao_lidera');

    expect(collect(linhasDoLog())->firstWhere('mensagem', 'escalas.lideranca.denied')['contexto']['motivo'])->toBe('sem_pessoa');
});

it('consulta a liderança uma vez por pedido', function (): void {
    criarCargo($this->org, $this->midia, pessoaId: $this->pessoa);

    $consultas = array_filter(
        sqlDe(fn () => esperarLiderados([$this->midia, $this->projecao, $this->iluminacao, $this->audiovisual])),
        fn (string $sql): bool => str_contains($sql, 'ocupacoes_cargo'),
    );

    expect($consultas)->toHaveCount(1);
});
