<?php

use App\Modules\Autorizacao\Domain\Permissao;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

/** Programação fixa e geração mensal de cultos (OIK-SPEC-0006 T-08; RN-16, RN-17, RN-23). */
const ROTA_FIXAS = '/api/v1/painel/programacoes-fixas';

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2027-02-10 12:00:00', 'UTC'));
    garantirParticaoDaAuditoria(now());
    $this->org = criarOrganizacao('Igreja Central');
    $this->sede = criarIgreja($this->org, 'Sede');
    $this->norte = criarIgreja($this->org, 'Norte');
    entrarNoPainel($this->org, $this->sede, [Permissao::ProgramacaoGerir], 'igreja', $this->sede);
});

/** @return array<string, mixed> */
function dadosDaFixa(array $dados = []): array
{
    return ['titulo' => 'Culto de domingo', 'tipo' => 'culto', 'dia_semana' => 0, 'inicio' => '18:00', 'fim' => '20:00', 'semanas' => [], ...$dados];
}

function criarFixa(int $igrejaId, array $dados = []): TestResponse
{
    return test()->postJson(ROTA_FIXAS, ['igreja' => uuidDe('igrejas', $igrejaId), ...dadosDaFixa($dados)]);
}

/** Escreve direto no banco, para igreja fora do alcance ou para a rotina. */
function inserirFixa(int $organizacaoId, int $igrejaId, array $dados = []): int
{
    return inserirComoDono('programacoes_fixas', [
        'organizacao_id' => $organizacaoId, 'igreja_id' => $igrejaId, 'titulo' => 'Culto de domingo', 'tipo' => 'culto',
        'dia_semana' => 0, 'inicio' => '18:00', 'recorrencia' => 'semanal', ...$dados,
    ]);
}

/** @return list<string> datas dos cultos não cancelados, em ordem */
function datasDosCultos(int $igrejaId): array
{
    return DB::connection('pgsql_dono')->table('cultos')->where('igreja_id', $igrejaId)->whereNull('cancelado_em')
        ->orderBy('data')->orderBy('inicio')->pluck('data')->all();
}

function rodarRotinaEm(string $quandoUtc): void
{
    test()->travelTo(CarbonImmutable::parse($quandoUtc, 'UTC'));
    test()->artisan('programacao:rotinas')->assertSuccessful();
}

it('cria, lista e altera a programação fixa', function (): void {
    $uuid = criarFixa($this->sede, ['semanas' => ['1', 'ultima']])->assertCreated()
        ->assertJsonPath('data.igreja.nome', 'Sede')
        ->assertJsonPath('data.titulo', 'Culto de domingo')
        ->assertJsonPath('data.tipo', 'culto')
        ->assertJsonPath('data.dia_semana', 0)
        ->assertJsonPath('data.inicio', '18:00')
        ->assertJsonPath('data.fim', '20:00')
        ->assertJsonPath('data.semanas', ['1', 'ultima'])
        ->assertJsonPath('data.dia_geracao', 1)
        ->assertJsonPath('data.ativa', true)
        ->json('data.uuid');

    $this->putJson(ROTA_FIXAS."/{$uuid}", dadosDaFixa(['titulo' => 'Vigília', 'fim' => null, 'dia_geracao' => 5, 'ativa' => false]))->assertOk()
        ->assertJsonPath('data.titulo', 'Vigília')
        ->assertJsonPath('data.fim', null)
        ->assertJsonPath('data.semanas', [])
        ->assertJsonPath('data.dia_geracao', 5)
        ->assertJsonPath('data.ativa', false);

    $this->getJson(ROTA_FIXAS)->assertOk()->assertJsonPath('data.*.uuid', [$uuid]);
});

it('recusa dados inválidos', function (string $campo, mixed $valor): void {
    criarFixa($this->sede, [$campo => $valor])->assertUnprocessable()->assertJsonValidationErrors($campo === 'semanas' ? 'semanas.0' : $campo);
})->with([
    'tipo' => ['tipo', 'show'],
    'dia da semana' => ['dia_semana', 7],
    'fim antes do início' => ['fim', '17:00'],
    'semana' => ['semanas', ['6']],
    'dia de geração que nem todo mês tem' => ['dia_geracao', 29],
]);

it('nega sem programacao.gerir e esconde a programação de outra igreja', function (): void {
    criarFixa($this->norte)->assertForbidden()->assertJsonPath('codigo', 'authz.denied');
    $deFora = uuidDe('programacoes_fixas', inserirFixa($this->org, $this->norte));
    $this->putJson(ROTA_FIXAS."/{$deFora}", dadosDaFixa())->assertNotFound()->assertJsonPath('codigo', 'programacao_inexistente');
    $this->getJson(ROTA_FIXAS)->assertOk()->assertJsonPath('data', []);
    $this->postJson(ROTA_FIXAS.'/gerar', ['mes' => '2027-03'])->assertOk()->assertJsonPath('data.criados', 0);
    $this->postJson(ROTA_FIXAS.'/gerar', ['mes' => '2027-03', 'igreja' => uuidDe('igrejas', $this->norte)])->assertForbidden();
    expect(datasDosCultos($this->norte))->toBe([]);

    entrarNoPainel($this->org, $this->sede, [Permissao::PessoasVer]);
    $this->getJson(ROTA_FIXAS)->assertForbidden();
    criarFixa($this->sede)->assertForbidden();
    $this->getJson(ROTA_FIXAS.'/previa?mes=2027-03')->assertForbidden();
    $this->postJson(ROTA_FIXAS.'/gerar', ['mes' => '2027-03'])->assertForbidden();
});

it('mostra a prévia com os pulados, sem gravar nada', function (): void {
    $programacao = criarFixa($this->sede)->json('data.uuid');
    inserirComoDono('dias_bloqueados', ['organizacao_id' => $this->org, 'igreja_id' => null, 'inicio' => '2027-03-13', 'fim' => '2027-03-14', 'motivo' => 'Retiro']);
    $existente = ['organizacao_id' => $this->org, 'igreja_id' => $this->sede, 'titulo' => 'culto de DOMINGO', 'tipo' => 'culto', 'inicio' => '18:00'];
    inserirComoDono('cultos', [...$existente, 'data' => '2027-03-21']);
    inserirComoDono('cultos', [...$existente, 'data' => '2027-03-28', 'cancelado_em' => now()]);

    $this->getJson(ROTA_FIXAS.'/previa?mes=2027-03')->assertOk()
        ->assertJsonPath('data.*.data', ['2027-03-07', '2027-03-14', '2027-03-21', '2027-03-28'])
        ->assertJsonPath('data.*.situacao', ['novo', 'dia_bloqueado', 'existente', 'cancelado'])
        ->assertJsonPath('data.0.programacao', $programacao)
        ->assertJsonPath('data.0.titulo', 'Culto de domingo')
        ->assertJsonPath('data.0.inicio', '18:00')
        ->assertJsonPath('data.0.igreja.nome', 'Sede');

    expect(DB::connection('pgsql_dono')->table('cultos')->count())->toBe(2)
        ->and(DB::connection('pgsql_dono')->table('programacao_geracoes')->count())->toBe(0);
});

it('gera os cultos do mês e, repetido, não duplica', function (): void {
    capturarLog();
    $programacao = criarFixa($this->sede)->json('data.uuid');
    inserirComoDono('dias_bloqueados', ['organizacao_id' => $this->org, 'igreja_id' => $this->sede, 'inicio' => '2027-03-14', 'fim' => '2027-03-14', 'motivo' => 'Retiro']);

    $this->postJson(ROTA_FIXAS.'/gerar', ['mes' => '2027-03'])->assertOk()->assertJsonPath('data.criados', 3);
    $this->postJson(ROTA_FIXAS.'/gerar', ['mes' => '2027-03'])->assertOk()->assertJsonPath('data.criados', 0);

    expect(datasDosCultos($this->sede))->toBe(['2027-03-07', '2027-03-21', '2027-03-28']);
    $culto = DB::connection('pgsql_dono')->table('cultos')->orderBy('data')->first();
    expect([$culto->titulo, $culto->tipo, $culto->inicio, $culto->fim])->toBe(['Culto de domingo', 'culto', '18:00:00', '20:00:00'])
        ->and(uuidDe('programacoes_fixas', $culto->programacao_id))->toBe($programacao)
        ->and(collect(linhasDoLog())->where('mensagem', 'programacao.cultos_gerados')->pluck('contexto.criados')->all())->toBe([3, 0]);
});

it('não recria o culto que a secretaria cancelou', function (): void {
    criarFixa($this->sede);
    $this->postJson(ROTA_FIXAS.'/gerar', ['mes' => '2027-03'])->assertOk();
    $uuid = $this->getJson('/api/v1/painel/cultos?mes=2027-03')->json('data.0.uuid');
    $this->deleteJson("/api/v1/painel/cultos/{$uuid}")->assertNoContent();

    $this->postJson(ROTA_FIXAS.'/gerar', ['mes' => '2027-03'])->assertOk()->assertJsonPath('data.criados', 0);
    expect(datasDosCultos($this->sede))->toBe(['2027-03-14', '2027-03-21', '2027-03-28']);
});

it('deixa de fora as datas desmarcadas na prévia, e a rotina as respeita', function (): void {
    $programacao = criarFixa($this->sede)->json('data.uuid');

    $this->postJson(ROTA_FIXAS.'/gerar', ['mes' => '2027-03', 'desmarcados' => [['programacao' => $programacao, 'data' => '2027-03-21']]])
        ->assertOk()->assertJsonPath('data.criados', 3);
    rodarRotinaEm('2027-02-11 05:00:00');

    expect(datasDosCultos($this->sede))->toBe(['2027-03-07', '2027-03-14', '2027-03-28']);
});

it('no mês corrente só gera de hoje em diante, e recusa mês passado', function (): void {
    criarFixa($this->sede);

    $this->postJson(ROTA_FIXAS.'/gerar', ['mes' => '2027-02'])->assertOk()->assertJsonPath('data.criados', 3);
    expect(datasDosCultos($this->sede))->toBe(['2027-02-14', '2027-02-21', '2027-02-28']);
    $this->postJson(ROTA_FIXAS.'/gerar', ['mes' => '2027-01'])->assertUnprocessable()->assertJsonValidationErrors(['mes' => 'mes_passado']);
    $this->getJson(ROTA_FIXAS.'/previa?mes=2027-01')->assertUnprocessable()->assertJsonValidationErrors(['mes' => 'mes_passado']);
});

it('duas programações iguais geram um culto só', function (): void {
    criarFixa($this->sede);
    criarFixa($this->sede, ['titulo' => 'CULTO DE DOMINGO', 'semanas' => ['1']]);

    $this->getJson(ROTA_FIXAS.'/previa?mes=2027-03')->assertOk()->assertJsonCount(5, 'data')->assertJsonPath('data.1.situacao', 'existente');
    $this->postJson(ROTA_FIXAS.'/gerar', ['mes' => '2027-03'])->assertOk()->assertJsonPath('data.criados', 4);
});

it('a rotina gera o mês seguinte no dia configurado, uma única vez', function (): void {
    $doDiaUm = inserirFixa($this->org, $this->sede, ['dia_geracao' => 1]);
    inserirFixa($this->org, $this->norte, ['dia_geracao' => 10, 'recorrencia' => '2']);
    inserirFixa($this->org, $this->sede, ['titulo' => 'Desligada', 'ativa' => false]);

    rodarRotinaEm('2027-03-01 08:00:00');
    expect(datasDosCultos($this->sede))->toBe(['2027-04-04', '2027-04-11', '2027-04-18', '2027-04-25'])
        ->and(datasDosCultos($this->norte))->toBe([]);

    // Apagado de vez: se a rotina gerasse o mês de novo, ele voltaria.
    DB::connection('pgsql_dono')->table('cultos')->where('data', '2027-04-11')->delete();
    rodarRotinaEm('2027-03-02 08:00:00');
    expect(datasDosCultos($this->sede))->toBe(['2027-04-04', '2027-04-18', '2027-04-25'])
        ->and(DB::connection('pgsql_dono')->table('programacao_geracoes')->where('programacao_id', $doDiaUm)->pluck('mes')->all())->toBe(['2027-04-01']);

    rodarRotinaEm('2027-03-10 08:00:00');
    expect(datasDosCultos($this->norte))->toBe(['2027-04-11']);
});

it('a rotina recupera o dia perdido', function (): void {
    inserirFixa($this->org, $this->sede);

    rodarRotinaEm('2027-03-03 08:00:00');

    expect(datasDosCultos($this->sede))->toHaveCount(4);
});

it('a rotina usa o dia no fuso da organização e pula dia bloqueado', function (): void {
    inserirFixa($this->org, $this->sede);
    inserirComoDono('programacao_geracoes', [
        'organizacao_id' => $this->org, 'programacao_id' => DB::connection('pgsql_dono')->table('programacoes_fixas')->value('id'), 'mes' => '2027-03-01', 'executada_em' => now(),
    ]);
    inserirComoDono('dias_bloqueados', ['organizacao_id' => $this->org, 'igreja_id' => $this->sede, 'inicio' => '2027-04-04', 'fim' => '2027-04-04', 'motivo' => 'Retiro']);

    // Em São Paulo ainda é 28 de fevereiro: o mês seguinte é março, já gerado.
    rodarRotinaEm('2027-03-01 02:30:00');
    expect(datasDosCultos($this->sede))->toBe([]);

    rodarRotinaEm('2027-03-01 08:00:00');
    expect(datasDosCultos($this->sede))->toBe(['2027-04-11', '2027-04-18', '2027-04-25']);
});

it('não aceita culto com programação de outra organização', function (): void {
    $fixa = inserirFixa($this->org, $this->sede);
    $outra = criarOrganizacao('Outra');

    inserirComoDono('cultos', [
        'organizacao_id' => $outra, 'igreja_id' => criarIgreja($outra), 'titulo' => 'X', 'tipo' => 'culto', 'data' => '2027-03-07', 'inicio' => '18:00', 'programacao_id' => $fixa,
    ]);
})->throws(QueryException::class, 'foreign key');
