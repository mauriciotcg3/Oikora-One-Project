<?php

use App\Modules\Autorizacao\Domain\Permissao;
use App\Modules\Escalas\Domain\Estrutura\MinisterioDesativado;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

/** Ministérios, hierarquia, cargos e ocupantes no painel (OIK-SPEC-0006 T-07; RN-02, RN-04, RN-24). */
const ROTA_MINISTERIOS = '/api/v1/painel/ministerios';
const ROTA_CARGOS = '/api/v1/painel/cargos';

beforeEach(function (): void {
    $this->org = criarOrganizacao('Igreja Central');
    $this->sede = criarIgreja($this->org, 'Sede');
    $this->norte = criarIgreja($this->org, 'Norte');
    $this->secretaria = entrarNoPainel($this->org, $this->sede, [Permissao::MinisteriosGerir], 'igreja', $this->sede);
});

function criarMinisterioPelaApi(int $igrejaId, string $nome, array $dados = []): TestResponse
{
    return test()->postJson(ROTA_MINISTERIOS, ['igreja' => uuidDe('igrejas', $igrejaId), 'nome' => $nome, ...$dados]);
}

/** @return array{pessoa: int, uuid: string, conta: int, acesso: int} Pessoa com conta e acesso ativo */
function voluntario(int $organizacaoId, int $igrejaId, string $nome): array
{
    $pessoa = criarPessoa($organizacaoId, $igrejaId, ['nome' => $nome]);
    $conta = criarConta(['email' => Str::slug($nome).'@exemplo.test', 'celular' => '+55117'.str_pad((string) $pessoa, 8, '0', STR_PAD_LEFT)]);

    return ['pessoa' => $pessoa, 'uuid' => uuidDe('pessoas', $pessoa), 'conta' => $conta, 'acesso' => criarAcesso($organizacaoId, $conta, $pessoa)];
}

/** @return list<int> contas avisadas, na ordem */
function contasAvisadas(string $tipo): array
{
    return DB::connection('pgsql_dono')->table('avisos')->where('tipo', $tipo)->orderBy('id')->pluck('conta_id')->all();
}

/** @return list<int> Pessoas que são membros vigentes */
function membrosVigentes(int $ministerioId): array
{
    return DB::connection('pgsql_dono')->table('membros_ministerio')->where('ministerio_id', $ministerioId)->whereNull('ate')->orderBy('id')->pluck('pessoa_id')->all();
}

it('cria, altera, desativa, reativa e exclui ministério', function (): void {
    $uuid = criarMinisterioPelaApi($this->sede, '  Mídia  ', ['descricao' => 'Som e imagem', 'cor' => '#7c3aed', 'usa_repertorio' => true])->assertCreated()
        ->assertJsonPath('data.nome', 'Mídia')
        ->assertJsonPath('data.igreja.nome', 'Sede')
        ->assertJsonPath('data.descricao', 'Som e imagem')
        ->assertJsonPath('data.cor', '#7c3aed')
        ->assertJsonPath('data.pai', null)
        ->assertJsonPath('data.troca_aprovacao', false)
        ->assertJsonPath('data.usa_repertorio', true)
        ->assertJsonPath('data.ativo', true)
        ->json('data.uuid');

    $this->putJson(ROTA_MINISTERIOS."/{$uuid}", ['nome' => 'Comunicação', 'troca_aprovacao' => true])->assertOk()
        ->assertJsonPath('data.nome', 'Comunicação')
        ->assertJsonPath('data.descricao', null)
        ->assertJsonPath('data.troca_aprovacao', true)
        ->assertJsonPath('data.ativo', true);
    $this->putJson(ROTA_MINISTERIOS."/{$uuid}", ['nome' => 'Comunicação', 'ativo' => false])->assertOk()->assertJsonPath('data.ativo', false);
    $this->putJson(ROTA_MINISTERIOS."/{$uuid}", ['nome' => 'Comunicação', 'ativo' => true])->assertOk()->assertJsonPath('data.ativo', true);
    $this->getJson(ROTA_MINISTERIOS)->assertOk()->assertJsonPath('data.*.uuid', [$uuid]);
    $this->deleteJson(ROTA_MINISTERIOS."/{$uuid}")->assertNoContent();
    $this->getJson(ROTA_MINISTERIOS)->assertOk()->assertJsonPath('data', []);
    $this->deleteJson(ROTA_MINISTERIOS."/{$uuid}")->assertNotFound()->assertJsonPath('codigo', 'ministerio_inexistente');

    foreach (['criado' => 1, 'alterado' => 2, 'desativado' => 1, 'excluido' => 1] as $evento => $vezes) {
        expect(auditoria("ministerio.{$evento}"))->toHaveCount($vezes)
            ->and(auditoria("ministerio.{$evento}")[0]->alvo_id)->toBe($uuid);
    }
});

it('não repete o nome na igreja, sem diferenciar maiúsculas', function (): void {
    $uuid = criarMinisterioPelaApi($this->sede, 'Mídia')->json('data.uuid');
    $outro = criarMinisterioPelaApi($this->sede, 'Banda')->json('data.uuid');
    criarMinisterio($this->org, $this->norte, 'Recepção');

    criarMinisterioPelaApi($this->sede, 'MÍDIA')->assertUnprocessable()->assertJsonValidationErrors(['nome' => 'nome_em_uso']);
    $this->putJson(ROTA_MINISTERIOS."/{$outro}", ['nome' => 'mídia'])->assertUnprocessable()->assertJsonValidationErrors(['nome' => 'nome_em_uso']);
    $this->putJson(ROTA_MINISTERIOS."/{$uuid}", ['nome' => 'mídia'])->assertOk();
    criarMinisterioPelaApi($this->sede, 'Recepção')->assertCreated();
});

it('nega sem ministerios.gerir na igreja e esconde ministério de outra', function (): void {
    $norte = criarMinisterio($this->org, $this->norte, 'Mídia');
    $cargo = uuidDe('cargos_ministerio', criarCargo($this->org, $norte));
    $uuid = uuidDe('ministerios', $norte);

    criarMinisterioPelaApi($this->norte, 'Banda')->assertForbidden()->assertJsonPath('codigo', 'authz.denied');
    $this->getJson(ROTA_MINISTERIOS.'?igreja='.uuidDe('igrejas', $this->norte))->assertForbidden();
    $this->getJson(ROTA_MINISTERIOS)->assertOk()->assertJsonPath('data', []);
    $this->putJson(ROTA_MINISTERIOS."/{$uuid}", ['nome' => 'X Y'])->assertNotFound();
    $this->deleteJson(ROTA_MINISTERIOS."/{$uuid}")->assertNotFound();
    $this->getJson(ROTA_MINISTERIOS."/{$uuid}/cargos")->assertNotFound();
    $this->postJson(ROTA_MINISTERIOS."/{$uuid}/cargos", ['nome' => 'Líder', 'lideranca' => true])->assertNotFound();
    $this->putJson(ROTA_CARGOS."/{$cargo}", ['nome' => 'Líder', 'lideranca' => true])->assertNotFound();
    $this->deleteJson(ROTA_CARGOS."/{$cargo}")->assertNotFound();
    $this->putJson(ROTA_CARGOS."/{$cargo}/ocupante", ['pessoa' => null])->assertNotFound();

    entrarNoPainel($this->org, $this->sede, [Permissao::PessoasVer]);
    $this->getJson(ROTA_MINISTERIOS)->assertForbidden();
    criarMinisterioPelaApi($this->sede, 'Banda')->assertForbidden();
    $this->deleteJson(ROTA_MINISTERIOS."/{$uuid}")->assertForbidden();
});

it('aceita pai de um nível só, ativo e da mesma igreja', function (): void {
    $midia = criarMinisterioPelaApi($this->sede, 'Mídia')->json('data.uuid');
    $projecao = criarMinisterioPelaApi($this->sede, 'Projeção', ['pai' => $midia])->assertCreated()->assertJsonPath('data.pai.nome', 'Mídia')->json('data.uuid');
    $banda = criarMinisterioPelaApi($this->sede, 'Banda')->json('data.uuid');
    $norte = uuidDe('ministerios', criarMinisterio($this->org, $this->norte, 'Mídia'));
    $inativo = uuidDe('ministerios', criarMinisterio($this->org, $this->sede, 'Antigo', ['ativo' => false]));
    $erro = fn (TestResponse $resposta, string $codigo) => $resposta->assertUnprocessable()->assertJsonValidationErrors(['pai' => $codigo]);

    $erro(criarMinisterioPelaApi($this->sede, 'Slides', ['pai' => $projecao]), 'pai_e_subministerio');
    $erro(criarMinisterioPelaApi($this->sede, 'Slides', ['pai' => $norte]), 'pai_inexistente');
    $erro(criarMinisterioPelaApi($this->sede, 'Slides', ['pai' => $inativo]), 'pai_inativo');
    $erro($this->putJson(ROTA_MINISTERIOS."/{$midia}", ['nome' => 'Mídia', 'pai' => $banda]), 'tem_subministerios');
    $erro($this->putJson(ROTA_MINISTERIOS."/{$midia}", ['nome' => 'Mídia', 'pai' => $midia]), 'pai_inexistente');
    $this->putJson(ROTA_MINISTERIOS."/{$projecao}", ['nome' => 'Projeção', 'pai' => $banda])->assertOk()->assertJsonPath('data.pai.nome', 'Banda');
});

it('não desativa nem exclui pai com sub-ministérios ativos, e diz quais são', function (): void {
    $midia = criarMinisterio($this->org, $this->sede, 'Mídia');
    criarMinisterio($this->org, $this->sede, 'Projeção', ['ministerio_pai_id' => $midia]);
    criarMinisterio($this->org, $this->sede, 'Iluminação', ['ministerio_pai_id' => $midia]);
    $uuid = uuidDe('ministerios', $midia);

    $this->putJson(ROTA_MINISTERIOS."/{$uuid}", ['nome' => 'Mídia', 'ativo' => false])->assertUnprocessable()
        ->assertJsonPath('codigo', 'tem_subministerios_ativos')->assertJsonPath('subministerios.*.nome', ['Iluminação', 'Projeção']);
    $this->deleteJson(ROTA_MINISTERIOS."/{$uuid}")->assertUnprocessable()->assertJsonPath('subministerios.*.nome', ['Iluminação', 'Projeção']);

    DB::connection('pgsql_dono')->table('ministerios')->where('ministerio_pai_id', $midia)->update(['ativo' => false]);
    $this->putJson(ROTA_MINISTERIOS."/{$uuid}", ['nome' => 'Mídia', 'ativo' => false])->assertOk();
    $projecao = DB::connection('pgsql_dono')->table('ministerios')->where('nome', 'Projeção')->value('uuid');
    $this->putJson(ROTA_MINISTERIOS."/{$projecao}", ['nome' => 'Projeção', 'pai' => $uuid, 'ativo' => true])->assertUnprocessable()->assertJsonValidationErrors(['pai' => 'pai_inativo']);
    $this->deleteJson(ROTA_MINISTERIOS."/{$uuid}")->assertNoContent();
    $this->getJson(ROTA_MINISTERIOS)->assertOk()->assertJsonPath('data.*.pai', [null, null]);
});

it('publica MinisterioDesativado depois do commit, só quando desativa', function (): void {
    Event::fake([MinisterioDesativado::class]);
    $id = criarMinisterio($this->org, $this->sede, 'Mídia');
    $rota = ROTA_MINISTERIOS.'/'.uuidDe('ministerios', $id);

    $this->putJson($rota, ['nome' => 'Mídia e som'])->assertOk();
    Event::assertNotDispatched(MinisterioDesativado::class);
    $this->putJson($rota, ['nome' => 'Mídia', 'ativo' => false])->assertOk();
    $this->putJson($rota, ['nome' => 'Mídia 2'])->assertOk()->assertJsonPath('data.ativo', false);

    Event::assertDispatchedTimes(MinisterioDesativado::class, 1);
    Event::assertDispatched(MinisterioDesativado::class, fn (MinisterioDesativado $fato): bool => $fato->organizacaoId === $this->org
        && $fato->ministerioId === $id && DB::transactionLevel() === 0);
});

it('cria, lista, altera e exclui cargos com e sem liderança', function (): void {
    $ministerio = ROTA_MINISTERIOS.'/'.uuidDe('ministerios', criarMinisterio($this->org, $this->sede, 'Mídia'));
    $lider = $this->postJson("{$ministerio}/cargos", ['nome' => 'Liderança da Mídia', 'lideranca' => true])->assertCreated()
        ->assertJsonPath('data.lideranca', true)->assertJsonPath('data.ocupante', null)->json('data.uuid');
    $apoio = $this->postJson("{$ministerio}/cargos", ['nome' => 'Apoio', 'lideranca' => false])->assertCreated()->json('data.uuid');
    $this->postJson("{$ministerio}/cargos", ['nome' => 'Sem dizer'])->assertUnprocessable()->assertJsonValidationErrors('lideranca');

    $this->putJson(ROTA_CARGOS."/{$apoio}", ['nome' => 'Vice', 'lideranca' => true])->assertOk()->assertJsonPath('data.nome', 'Vice')->assertJsonPath('data.lideranca', true);
    $this->getJson("{$ministerio}/cargos")->assertOk()->assertJsonPath('data.*.uuid', [$lider, $apoio]);
    $this->deleteJson(ROTA_CARGOS."/{$apoio}")->assertNoContent();
    $this->getJson("{$ministerio}/cargos")->assertOk()->assertJsonPath('data.*.uuid', [$lider]);
});

it('troca o ocupante na hora: o anterior continua membro, e os dois são avisados', function (): void {
    $midia = criarMinisterio($this->org, $this->sede, 'Mídia');
    $cargo = uuidDe('cargos_ministerio', criarCargo($this->org, $midia));
    $rota = ROTA_CARGOS."/{$cargo}/ocupante";
    $paulo = voluntario($this->org, $this->sede, 'Paulo');
    $ana = voluntario($this->org, $this->sede, 'Ana');

    $this->putJson($rota, ['pessoa' => $paulo['uuid']])->assertOk()
        ->assertJsonPath('data.ocupante.uuid', $paulo['uuid'])->assertJsonPath('data.ocupante.nome', 'Paulo');
    $this->putJson($rota, ['pessoa' => $paulo['uuid']])->assertOk();
    expect(contasAvisadas('servico.cargo_atribuido'))->toBe([$paulo['conta']])
        ->and(auditoria('ministerio.cargo_ocupado'))->toHaveCount(1);

    $this->putJson($rota, ['pessoa' => $ana['uuid']])->assertOk()->assertJsonPath('data.ocupante.nome', 'Ana');
    expect(contasAvisadas('servico.cargo_atribuido'))->toBe([$paulo['conta'], $ana['conta']])
        ->and(contasAvisadas('servico.cargo_retirado'))->toBe([$paulo['conta']])
        ->and(membrosVigentes($midia))->toBe([$paulo['pessoa'], $ana['pessoa']])
        ->and(auditoria('ministerio.cargo_ocupado')[1]->metadados)->toEqual([
            'ministerio_id' => uuidDe('ministerios', $midia), 'cargo_id' => $cargo, 'lideranca' => true,
            'pessoa_anterior_id' => $paulo['uuid'], 'pessoa_nova_id' => $ana['uuid'],
        ]);

    $this->putJson($rota, ['pessoa' => null])->assertOk()->assertJsonPath('data.ocupante', null);
    $this->putJson($rota, ['pessoa' => null])->assertOk();
    expect(contasAvisadas('servico.cargo_retirado'))->toBe([$paulo['conta'], $ana['conta']])
        ->and(auditoria('ministerio.cargo_desocupado'))->toHaveCount(1)
        ->and(auditoria('ministerio.cargo_desocupado')[0]->metadados['pessoa_anterior_id'])->toBe($ana['uuid']);

    // Voltar ao cargo é outra ocupação: avisa de novo.
    $this->putJson($rota, ['pessoa' => $paulo['uuid']])->assertOk();
    expect(contasAvisadas('servico.cargo_atribuido'))->toBe([$paulo['conta'], $ana['conta'], $paulo['conta']])
        ->and(membrosVigentes($midia))->toBe([$paulo['pessoa'], $ana['pessoa']]);
});

it('só aceita no cargo Pessoa da organização com acesso ativo', function (): void {
    $midia = criarMinisterio($this->org, $this->sede, 'Mídia');
    $rota = ROTA_CARGOS.'/'.uuidDe('cargos_ministerio', criarCargo($this->org, $midia)).'/ocupante';
    $semConta = criarPessoa($this->org, $this->sede);
    $revogado = voluntario($this->org, $this->sede, 'Rui');
    DB::connection('pgsql_dono')->table('acessos')->where('id', $revogado['acesso'])->update(['estado' => 'revogado', 'revogado_em' => now()]);
    $outra = criarOrganizacao('Outra');
    $deFora = voluntario($outra, criarIgreja($outra), 'Davi');

    foreach ([uuidDe('pessoas', $semConta) => 'pessoa_sem_acesso', $revogado['uuid'] => 'pessoa_sem_acesso', $deFora['uuid'] => 'pessoa_inexistente'] as $pessoa => $codigo) {
        $this->putJson($rota, ['pessoa' => $pessoa])->assertUnprocessable()->assertJsonValidationErrors(['pessoa' => $codigo]);
    }
    $this->putJson($rota, [])->assertUnprocessable()->assertJsonValidationErrors('pessoa');
    expect(membrosVigentes($midia))->toBe([])->and(auditoria('ministerio.cargo_ocupado'))->toBe([]);
});

it('excluir o cargo ou o ministério retira o ocupante, com aviso e auditoria', function (): void {
    $midia = criarMinisterio($this->org, $this->sede, 'Mídia');
    $paulo = voluntario($this->org, $this->sede, 'Paulo');
    $ana = voluntario($this->org, $this->sede, 'Ana');
    $cargo = uuidDe('cargos_ministerio', criarCargo($this->org, $midia, 'Vice', true, $paulo['pessoa']));
    criarCargo($this->org, $midia, 'Líder', true, $ana['pessoa']);

    $this->deleteJson(ROTA_CARGOS."/{$cargo}")->assertNoContent();
    expect(contasAvisadas('servico.cargo_retirado'))->toBe([$paulo['conta']]);
    $this->deleteJson(ROTA_MINISTERIOS.'/'.uuidDe('ministerios', $midia))->assertNoContent();
    expect(contasAvisadas('servico.cargo_retirado'))->toBe([$paulo['conta'], $ana['conta']])
        ->and(auditoria('ministerio.cargo_desocupado'))->toHaveCount(2);
});

it('audita quando o cargo ocupado ganha ou perde a liderança', function (): void {
    $midia = criarMinisterio($this->org, $this->sede, 'Mídia');
    $paulo = voluntario($this->org, $this->sede, 'Paulo');
    $cargo = uuidDe('cargos_ministerio', criarCargo($this->org, $midia, 'Apoio', false, $paulo['pessoa']));

    $this->putJson(ROTA_CARGOS."/{$cargo}", ['nome' => 'Apoio geral', 'lideranca' => false])->assertOk();
    expect(auditoria('ministerio.cargo_ocupado'))->toBe([]);
    $this->putJson(ROTA_CARGOS."/{$cargo}", ['nome' => 'Líder', 'lideranca' => true])->assertOk()->assertJsonPath('data.ocupante.nome', 'Paulo');

    $metadados = auditoria('ministerio.cargo_ocupado')[0]->metadados;
    expect([$metadados['lideranca'], $metadados['pessoa_anterior_id'], $metadados['pessoa_nova_id']])->toBe([true, $paulo['uuid'], $paulo['uuid']]);
});
