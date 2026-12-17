<?php

use App\Modules\Escalas\Presentation\AutorizarLideranca;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/** Delegação de "criar escala" (OIK-SPEC-0006 T-09; OIK-ADR-0017 §2, §5; RN-05, RN-06). */
beforeEach(function (): void {
    foreach (['lidera', 'monta'] as $capacidade) {
        Route::middleware(['membro', AutorizarLideranca::class.":{$capacidade}"])
            ->get("api/v1/membro/teste/{$capacidade}/{ministerio}", fn (): JsonResponse => new JsonResponse(['ok' => true]));
    }
    $this->org = criarOrganizacao('Igreja Central');
    $this->sede = criarIgreja($this->org, 'Sede');
    $this->midia = criarMinisterio($this->org, $this->sede, 'Mídia');
    $this->projecao = criarMinisterio($this->org, $this->sede, 'Projeção', ['ministerio_pai_id' => $this->midia]);
    $this->paulo = criarMembroComConta($this->org, $this->sede, 'Paulo');
    $this->fernando = criarMembroComConta($this->org, $this->sede, 'Fernando');
    $this->cargo = criarCargo($this->org, $this->midia, pessoaId: $this->paulo['pessoa']);
    $this->participacao = criarMembroDoMinisterio($this->org, $this->midia, $this->fernando['pessoa']);
    $this->capacidade = fn (string $capacidade, int $ministerio) => $this->getJson("/api/v1/membro/teste/{$capacidade}/".uuidDe('ministerios', $ministerio));
    entrarComoMembro($this->paulo);
});

it('o líder delega a um membro, que passa a montar só aquele ministério', function (): void {
    $resposta = $this->postJson(rotaDaLideranca($this->midia, '/delegacoes'), ['pessoa' => $this->fernando['uuid']])->assertCreated()
        ->assertJsonPath('data.pessoa.uuid', $this->fernando['uuid'])
        ->assertJsonPath('data.pessoa.nome', 'Fernando');
    // Repetir não cria outra.
    $this->postJson(rotaDaLideranca($this->midia, '/delegacoes'), ['pessoa' => $this->fernando['uuid']])->assertOk()
        ->assertJsonPath('data.uuid', $resposta->json('data.uuid'));
    $this->getJson(rotaDaLideranca($this->midia, '/delegacoes'))->assertOk()->assertJsonPath('data.*.uuid', [$resposta->json('data.uuid')]);

    entrarComoMembro($this->fernando);
    ($this->capacidade)('monta', $this->midia)->assertOk();
    ($this->capacidade)('monta', $this->projecao)->assertForbidden()->assertJsonPath('codigo', 'nao_lidera');
    ($this->capacidade)('lidera', $this->midia)->assertForbidden()->assertJsonPath('codigo', 'capacidade_de_lider');
});

it('o membro do ministério pai recebe a delegação do sub-ministério', function (): void {
    $this->postJson(rotaDaLideranca($this->projecao, '/delegacoes'), ['pessoa' => $this->fernando['uuid']])->assertCreated();

    entrarComoMembro($this->fernando);
    ($this->capacidade)('monta', $this->projecao)->assertOk();
    ($this->capacidade)('monta', $this->midia)->assertForbidden();
});

it('não delega a quem não é membro nem a Pessoa que não existe', function (): void {
    $visitante = criarPessoa($this->org, $this->sede);
    $daProjecao = criarPessoa($this->org, $this->sede);
    criarMembroDoMinisterio($this->org, $this->projecao, $daProjecao);
    $deOutra = criarPessoa($outra = criarOrganizacao('Outra'), criarIgreja($outra));

    foreach ([$visitante, $daProjecao] as $pessoa) {
        $this->postJson(rotaDaLideranca($this->midia, '/delegacoes'), ['pessoa' => uuidDe('pessoas', $pessoa)])
            ->assertUnprocessable()->assertJsonValidationErrors(['pessoa' => 'pessoa_nao_e_membro']);
    }
    $this->postJson(rotaDaLideranca($this->midia, '/delegacoes'), ['pessoa' => uuidDe('pessoas', $deOutra)])
        ->assertUnprocessable()->assertJsonValidationErrors(['pessoa' => 'pessoa_inexistente']);
});

it('o delegado não delega, não vê as delegações e não cria cargo', function (): void {
    $delegacao = uuidDe('delegacoes_escala', criarDelegacao($this->org, $this->midia, $this->fernando['pessoa']));
    entrarComoMembro($this->fernando);
    capturarLog();

    $this->postJson(rotaDaLideranca($this->midia, '/delegacoes'), ['pessoa' => $this->paulo['uuid']])->assertForbidden()->assertJsonPath('codigo', 'capacidade_de_lider');
    $this->getJson(rotaDaLideranca($this->midia, '/delegacoes'))->assertForbidden()->assertJsonPath('codigo', 'capacidade_de_lider');
    $this->deleteJson(rotaDaLideranca($this->midia, "/delegacoes/{$delegacao}"))->assertForbidden()->assertJsonPath('codigo', 'capacidade_de_lider');
    $this->postJson('/api/v1/painel/ministerios/'.uuidDe('ministerios', $this->midia).'/cargos', ['nome' => 'Chefe', 'lideranca' => true])->assertForbidden();

    expect(collect(linhasDoLog())->firstWhere('mensagem', 'escalas.lideranca.denied')['contexto']['motivo'])->toBe('capacidade_de_lider')
        ->and(conteudoDoLog())->not->toContain('Fernando');
});

it('a retirada tira o acesso no pedido seguinte', function (): void {
    $delegacao = uuidDe('delegacoes_escala', criarDelegacao($this->org, $this->midia, $this->fernando['pessoa']));
    entrarComoMembro($this->fernando);
    ($this->capacidade)('monta', $this->midia)->assertOk();

    entrarComoMembro($this->paulo);
    // A delegação de um ministério não é retirada pela rota de outro.
    $this->deleteJson(rotaDaLideranca($this->projecao, "/delegacoes/{$delegacao}"))->assertNotFound()->assertJsonPath('codigo', 'delegacao_inexistente');
    $this->deleteJson(rotaDaLideranca($this->midia, "/delegacoes/{$delegacao}"))->assertNoContent();
    $this->deleteJson(rotaDaLideranca($this->midia, "/delegacoes/{$delegacao}"))->assertNotFound();
    $this->getJson(rotaDaLideranca($this->midia, '/delegacoes'))->assertOk()->assertJsonPath('data', []);

    entrarComoMembro($this->fernando);
    ($this->capacidade)('monta', $this->midia)->assertForbidden()->assertJsonPath('codigo', 'nao_lidera');
});

it('a troca de líder mantém a delegação', function (): void {
    criarDelegacao($this->org, $this->midia, $this->fernando['pessoa']);
    DB::connection('pgsql_dono')->table('ocupacoes_cargo')->where('cargo_id', $this->cargo)->update(['ate' => now()]);

    $this->getJson(rotaDaLideranca($this->midia, '/delegacoes'))->assertForbidden()->assertJsonPath('codigo', 'nao_lidera');
    entrarComoMembro($this->fernando);
    ($this->capacidade)('monta', $this->midia)->assertOk();
});

it('o delegado que deixa de ser membro, ou cujo ministério é desativado, não monta mais', function (string $caso): void {
    criarDelegacao($this->org, $this->midia, $this->fernando['pessoa']);
    entrarComoMembro($this->fernando);
    ($this->capacidade)('monta', $this->midia)->assertOk();

    $dono = DB::connection('pgsql_dono');
    $caso === 'membro'
        ? $dono->table('membros_ministerio')->where('id', $this->participacao)->update(['ate' => now()])
        : $dono->table('ministerios')->where('id', $this->midia)->update(['ativo' => false]);

    ($this->capacidade)('monta', $this->midia)->assertForbidden()->assertJsonPath('codigo', 'nao_lidera');
})->with(['membro', 'ministério']);

it('avisa o delegado e audita quem concedeu e quem retirou', function (): void {
    $uuid = $this->postJson(rotaDaLideranca($this->midia, '/delegacoes'), ['pessoa' => $this->fernando['uuid']])->json('data.uuid');
    $this->deleteJson(rotaDaLideranca($this->midia, "/delegacoes/{$uuid}"))->assertNoContent();

    foreach (['concedida', 'retirada'] as $fato) {
        $avisos = DB::connection('pgsql_dono')->table('avisos')->where('tipo', "servico.delegacao_{$fato}")->get();
        $evento = auditoria("ministerio.delegacao_{$fato}");
        expect($avisos->pluck('conta_id')->all())->toBe([$this->fernando['conta']])
            ->and($evento)->toHaveCount(1)
            ->and($evento[0]->metadados)->toEqual(['ministerio_id' => uuidDe('ministerios', $this->midia), 'pessoa_id' => $this->fernando['uuid']])
            ->and($evento[0]->acesso_id)->toBe($this->paulo['acesso'])
            ->and($evento[0]->canal)->toBe('membro');
    }
});

it('delega a membro sem conta, sem aviso', function (): void {
    $semConta = criarPessoa($this->org, $this->sede, ['nome' => 'Rita']);
    criarMembroDoMinisterio($this->org, $this->midia, $semConta);

    $this->postJson(rotaDaLideranca($this->midia, '/delegacoes'), ['pessoa' => uuidDe('pessoas', $semConta)])->assertCreated();

    expect(DB::connection('pgsql_dono')->table('avisos')->count())->toBe(0);
});
