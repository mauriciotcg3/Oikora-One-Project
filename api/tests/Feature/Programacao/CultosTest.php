<?php

use App\Modules\Autorizacao\Domain\Permissao;
use App\Modules\Programacao\Contracts\Culto;
use App\Modules\Programacao\Contracts\Cultos;
use App\Modules\Programacao\Contracts\Eventos\CultoAlterado;
use App\Modules\Programacao\Contracts\Eventos\CultoCancelado;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;

/** Cultos, dias sem culto e agenda (OIK-SPEC-0006 T-06; OIK-ADR-0018 §1; RN-16). */
const ROTA_CULTOS = '/api/v1/painel/cultos';
const ROTA_BLOQUEIOS = '/api/v1/painel/dias-bloqueados';

beforeEach(function (): void {
    $this->org = criarOrganizacao('Igreja Central');
    $this->sede = criarIgreja($this->org, 'Sede');
    $this->norte = criarIgreja($this->org, 'Norte');
    $this->secretaria = entrarNoPainel($this->org, $this->sede, [Permissao::ProgramacaoGerir], 'igreja', $this->sede);
});

/** @return array<string, mixed> */
function dadosDoCulto(array $dados = []): array
{
    return ['titulo' => 'Culto da Família', 'tipo' => 'culto', 'data' => '2027-03-07', 'inicio' => '18:00', 'fim' => '20:00', 'recado' => 'Santa ceia', ...$dados];
}

function criarCultoPelaApi(int $igrejaId, array $dados = []): TestResponse
{
    return test()->postJson(ROTA_CULTOS, ['igreja' => uuidDe('igrejas', $igrejaId), ...dadosDoCulto($dados)]);
}

function bloquear(?int $igrejaId, string $inicio, string $fim, array $dados = []): TestResponse
{
    return test()->postJson(ROTA_BLOQUEIOS, [
        'igreja' => $igrejaId === null ? null : uuidDe('igrejas', $igrejaId),
        'inicio' => $inicio, 'fim' => $fim, 'motivo' => 'Retiro', ...$dados,
    ]);
}

/** Escreve direto no banco, para culto de igreja fora do alcance de quem está logado. */
function inserirCulto(int $organizacaoId, int $igrejaId, array $dados = []): int
{
    return inserirComoDono('cultos', [
        'organizacao_id' => $organizacaoId, 'igreja_id' => $igrejaId, 'titulo' => 'Culto', 'tipo' => 'culto',
        'data' => '2027-03-07', 'inicio' => '18:00', ...$dados,
    ]);
}

it('cria, altera e cancela um culto, com log e auditoria', function (): void {
    capturarLog();
    $uuid = criarCultoPelaApi($this->sede)->assertCreated()
        ->assertJsonPath('data.titulo', 'Culto da Família')
        ->assertJsonPath('data.tipo', 'culto')
        ->assertJsonPath('data.data', '2027-03-07')
        ->assertJsonPath('data.inicio', '18:00')
        ->assertJsonPath('data.fim', '20:00')
        ->assertJsonPath('data.recado', 'Santa ceia')
        ->assertJsonPath('data.igreja.nome', 'Sede')
        ->json('data.uuid');

    $this->putJson(ROTA_CULTOS."/{$uuid}", dadosDoCulto(['titulo' => 'Vigília', 'tipo' => 'especial', 'fim' => null, 'recado' => null]))->assertOk()
        ->assertJsonPath('data.titulo', 'Vigília')
        ->assertJsonPath('data.fim', null);

    $this->getJson(ROTA_CULTOS.'?mes=2027-03')->assertOk()->assertJsonPath('data.*.uuid', [$uuid]);
    $this->deleteJson(ROTA_CULTOS."/{$uuid}")->assertNoContent();
    $this->getJson(ROTA_CULTOS.'?mes=2027-03')->assertOk()->assertJsonPath('data', []);
    $this->deleteJson(ROTA_CULTOS."/{$uuid}")->assertNotFound()->assertJsonPath('codigo', 'culto_inexistente');

    $evento = auditoria('culto.cancelado');
    expect($evento)->toHaveCount(1)
        ->and($evento[0]->alvo_id)->toBe($uuid)
        ->and((int) $evento[0]->igreja_id)->toBe($this->sede)
        ->and($evento[0]->metadados)->toBe(['data' => '2027-03-07'])
        ->and(collect(linhasDoLog())->pluck('mensagem')->intersect(['programacao.culto_criado', 'programacao.culto_alterado', 'programacao.culto_cancelado'])->values()->all())
        ->toBe(['programacao.culto_criado', 'programacao.culto_alterado', 'programacao.culto_cancelado']);
});

it('aceita os quatro tipos e recusa dados inválidos', function (): void {
    foreach (['culto', 'reuniao', 'evento', 'especial'] as $tipo) {
        criarCultoPelaApi($this->sede, ['tipo' => $tipo])->assertCreated();
    }

    foreach (['tipo' => 'show', 'data' => '2027-02-30', 'inicio' => '25:00', 'titulo' => '', 'fim' => '17:00'] as $campo => $valor) {
        criarCultoPelaApi($this->sede, [$campo => $valor])->assertUnprocessable()->assertJsonValidationErrors($campo);
    }
    $this->getJson(ROTA_CULTOS.'?mes=2027-13')->assertUnprocessable();
});

it('nega sem programacao.gerir na igreja e esconde culto de outra', function (): void {
    criarCultoPelaApi($this->norte)->assertForbidden()->assertJsonPath('codigo', 'authz.denied');
    $deFora = uuidDe('cultos', inserirCulto($this->org, $this->norte));
    $this->putJson(ROTA_CULTOS."/{$deFora}", dadosDoCulto())->assertNotFound();
    $this->deleteJson(ROTA_CULTOS."/{$deFora}")->assertNotFound();
    $this->getJson(ROTA_CULTOS.'?mes=2027-03')->assertOk()->assertJsonPath('data', []);
    $this->getJson(ROTA_CULTOS.'?mes=2027-03&igreja='.uuidDe('igrejas', $this->norte))->assertForbidden();

    entrarNoPainel($this->org, $this->sede, [Permissao::PessoasVer]);
    criarCultoPelaApi($this->sede)->assertForbidden();
    $this->getJson(ROTA_CULTOS.'?mes=2027-03')->assertForbidden();
    $this->getJson('/api/v1/painel/agenda?mes=2027-03')->assertForbidden();
    $this->getJson(ROTA_BLOQUEIOS)->assertForbidden();
    bloquear($this->sede, '2027-03-01', '2027-03-02')->assertForbidden();
});

it('recusa culto em dia bloqueado, ao criar e ao mudar a data', function (): void {
    $uuid = criarCultoPelaApi($this->sede, ['data' => '2027-03-01'])->json('data.uuid');
    bloquear($this->sede, '2027-03-05', '2027-03-08')->assertCreated();

    criarCultoPelaApi($this->sede, ['data' => '2027-03-05'])->assertUnprocessable()->assertJsonValidationErrors(['data' => 'dia_bloqueado']);
    criarCultoPelaApi($this->sede, ['data' => '2027-03-08'])->assertUnprocessable();
    criarCultoPelaApi($this->sede, ['data' => '2027-03-09'])->assertCreated();
    $this->putJson(ROTA_CULTOS."/{$uuid}", dadosDoCulto(['data' => '2027-03-06']))->assertUnprocessable()->assertJsonValidationErrors(['data' => 'dia_bloqueado']);
});

it('bloqueia até 62 dias, e todas as igrejas só com programacao.bloqueios.todas', function (): void {
    bloquear($this->sede, '2027-07-01', '2027-09-01')->assertUnprocessable()->assertJsonValidationErrors(['fim' => 'periodo_longo']);
    bloquear($this->sede, '2027-07-02', '2027-07-01')->assertUnprocessable()->assertJsonValidationErrors('fim');
    bloquear($this->sede, '2027-07-01', '2027-08-31')->assertCreated()->assertJsonPath('data.igreja.nome', 'Sede');
    bloquear(null, '2027-10-01', '2027-10-02')->assertForbidden();
    $this->postJson(ROTA_BLOQUEIOS, ['inicio' => '2027-10-01', 'fim' => '2027-10-02', 'motivo' => 'x'])->assertUnprocessable()->assertJsonValidationErrors('igreja');

    entrarNoPainel($this->org, $this->sede, [Permissao::ProgramacaoGerir, Permissao::ProgramacaoBloqueiosTodas]);
    $uuid = bloquear(null, '2027-10-01', '2027-10-02')->assertCreated()->assertJsonPath('data.igreja', null)->json('data.uuid');
    criarCultoPelaApi($this->norte, ['data' => '2027-10-01'])->assertUnprocessable();

    $eventos = auditoria('programacao.dia_bloqueado');
    expect($eventos)->toHaveCount(2)
        ->and($eventos[1]->metadados)->toEqual(['inicio' => '2027-10-01', 'fim' => '2027-10-02', 'todas_as_igrejas' => true, 'cultos_cancelados' => 0]);

    // Quem só gere a própria igreja vê o bloqueio geral, mas não o retira.
    entrarNoPainel($this->org, $this->sede, [Permissao::ProgramacaoGerir], 'igreja', $this->sede);
    $this->deleteJson(ROTA_BLOQUEIOS."/{$uuid}")->assertForbidden();
});

it('pede confirmação para bloquear período com culto e, confirmado, cancela e publica', function (): void {
    Event::fake([CultoCancelado::class]);
    $uuid = criarCultoPelaApi($this->sede)->json('data.uuid');
    criarCultoPelaApi($this->sede, ['data' => '2027-03-20'])->assertCreated();
    $daNorte = inserirCulto($this->org, $this->norte);

    bloquear($this->sede, '2027-03-06', '2027-03-08')->assertConflict()
        ->assertJsonPath('codigo', 'cultos_no_periodo')
        ->assertJsonPath('cultos.*.uuid', [$uuid]);
    Event::assertNotDispatched(CultoCancelado::class);
    expect(DB::connection('pgsql_dono')->table('dias_bloqueados')->count())->toBe(0);

    $bloqueio = bloquear($this->sede, '2027-03-06', '2027-03-08', ['confirmar' => true])->assertCreated()
        ->assertJsonPath('meta.cultos_cancelados.*.uuid', [$uuid])->json('data.uuid');

    Event::assertDispatchedTimes(CultoCancelado::class, 1);
    Event::assertDispatched(CultoCancelado::class, fn (CultoCancelado $fato): bool => $fato->organizacaoId === $this->org
        && $fato->culto->uuid === $uuid && $fato->culto->data === '2027-03-07' && DB::transactionLevel() === 0);
    expect(auditoria('culto.cancelado')[0]->metadados)->toEqual(['data' => '2027-03-07', 'dia_bloqueado_id' => $bloqueio])
        ->and(auditoria('programacao.dia_bloqueado')[0]->metadados['cultos_cancelados'])->toBe(1)
        ->and(DB::connection('pgsql_dono')->table('cultos')->where('id', $daNorte)->value('cancelado_em'))->toBeNull();

    $this->deleteJson(ROTA_BLOQUEIOS."/{$bloqueio}")->assertNoContent();
    $this->getJson(ROTA_CULTOS.'?mes=2027-03')->assertOk()->assertJsonPath('data.*.data', ['2027-03-20']);
    expect(auditoria('programacao.dia_desbloqueado'))->toHaveCount(1);
    $this->deleteJson(ROTA_BLOQUEIOS."/{$bloqueio}")->assertNotFound()->assertJsonPath('codigo', 'bloqueio_inexistente');
});

it('lista os bloqueios em vigor e futuros da igreja e os gerais', function (): void {
    $dia = fn (int $distancia): string => now('America/Sao_Paulo')->addDays($distancia)->toDateString();
    $base = ['organizacao_id' => $this->org, 'motivo' => 'x'];
    inserirComoDono('dias_bloqueados', [...$base, 'igreja_id' => $this->sede, 'inicio' => $dia(-9), 'fim' => $dia(-1)]);
    inserirComoDono('dias_bloqueados', [...$base, 'igreja_id' => $this->norte, 'inicio' => $dia(20), 'fim' => $dia(21)]);
    inserirComoDono('dias_bloqueados', [...$base, 'igreja_id' => null, 'inicio' => $dia(20), 'fim' => $dia(21)]);
    inserirComoDono('dias_bloqueados', [...$base, 'igreja_id' => $this->sede, 'inicio' => $dia(-5), 'fim' => $dia(0)]);

    $this->getJson(ROTA_BLOQUEIOS)->assertOk()
        ->assertJsonPath('data.*.inicio', [$dia(-5), $dia(20)])
        ->assertJsonPath('data.1.igreja', null)
        ->assertJsonPath('data.0.acoes', ['desbloquear'])
        ->assertJsonPath('data.1.acoes', []);
});

it('monta a agenda do mês com cultos, feriados e bloqueios', function (): void {
    criarCultoPelaApi($this->sede, ['data' => '2027-03-28'])->assertCreated();
    criarCultoPelaApi($this->sede, ['data' => '2027-04-04'])->assertCreated();
    bloquear($this->sede, '2027-02-27', '2027-03-02')->assertCreated();
    inserirCulto($this->org, $this->norte, ['data' => '2027-03-28', 'titulo' => 'Culto da Norte']);

    $this->getJson('/api/v1/painel/agenda?mes=2027-03&igreja='.uuidDe('igrejas', $this->sede))->assertOk()
        ->assertJsonPath('data.mes', '2027-03')
        ->assertJsonPath('data.cultos.*.data', ['2027-03-28'])
        ->assertJsonPath('data.feriados.*.nome', ['Sexta-feira Santa', 'Páscoa'])
        ->assertJsonPath('data.bloqueios.*.inicio', ['2027-02-27']);

    entrarNoPainel($this->org, $this->sede, [Permissao::ProgramacaoGerir]);
    $this->getJson('/api/v1/painel/agenda?mes=2027-03')->assertOk()->assertJsonCount(2, 'data.cultos');
    $this->getJson('/api/v1/painel/agenda')->assertUnprocessable()->assertJsonValidationErrors('mes');
});

it('publica CultoAlterado só quando muda data ou horário', function (): void {
    Event::fake([CultoAlterado::class]);
    $uuid = criarCultoPelaApi($this->sede)->json('data.uuid');

    $this->putJson(ROTA_CULTOS."/{$uuid}", dadosDoCulto(['titulo' => 'Outro nome', 'recado' => null]))->assertOk();
    Event::assertNotDispatched(CultoAlterado::class);

    $this->putJson(ROTA_CULTOS."/{$uuid}", dadosDoCulto(['inicio' => '19:00']))->assertOk();
    Event::assertDispatched(CultoAlterado::class, fn (CultoAlterado $fato): bool => $fato->organizacaoId === $this->org
        && $fato->antes->inicio === '18:00' && $fato->culto->inicio === '19:00' && $fato->culto->uuid === $uuid);
});

it('oferece aos outros módulos o culto por id, do mês por igreja e do dia', function (): void {
    $a = inserirCulto($this->org, $this->sede, ['data' => '2027-03-07', 'inicio' => '19:00', 'fim' => '21:00']);
    $b = inserirCulto($this->org, $this->sede, ['data' => '2027-03-07', 'inicio' => '09:00']);
    $c = inserirCulto($this->org, $this->norte, ['data' => '2027-03-07', 'inicio' => '10:00']);
    inserirCulto($this->org, $this->sede, ['data' => '2027-04-01']);
    $cancelado = inserirCulto($this->org, $this->sede, ['data' => '2027-03-08', 'cancelado_em' => now()]);

    noContexto($this->org, null, function () use ($a, $b, $c, $cancelado): void {
        $cultos = app(Cultos::class);
        $ids = fn (array $lista): array => array_map(fn (Culto $culto): int => $culto->id, $lista);

        $porId = $cultos->porId($a);
        expect([$porId->igrejaId, $porId->data, $porId->inicio, $porId->fim, $porId->cancelado])->toBe([$this->sede, '2027-03-07', '19:00', '21:00', false])
            ->and($cultos->porUuid(uuidDe('cultos', $a))->id)->toBe($a)
            ->and($cultos->porId($cancelado)->cancelado)->toBeTrue()
            ->and($cultos->porId(999999))->toBeNull()
            ->and($ids($cultos->doMes([$this->sede], '2027-03')))->toBe([$b, $a])
            ->and($ids($cultos->doMes([$this->sede, $this->norte], '2027-03')))->toBe([$b, $c, $a])
            ->and($ids($cultos->doDia('2027-03-07')))->toBe([$b, $c, $a]);
    });
});
