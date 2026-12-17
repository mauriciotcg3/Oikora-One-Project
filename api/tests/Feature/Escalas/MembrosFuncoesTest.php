<?php

use App\Modules\Autorizacao\Domain\Permissao;
use App\Modules\Pessoas\Contracts\ExibicaoDaPessoa;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Funções, membros e habilidades do ministério (OIK-SPEC-0006 T-10; RN-01, RN-06, RN-20). */
beforeEach(function (): void {
    $this->org = criarOrganizacao('Igreja Central');
    $this->sede = criarIgreja($this->org, 'Sede');
    $this->midia = criarMinisterio($this->org, $this->sede, 'Mídia');
    $this->projecao = criarMinisterio($this->org, $this->sede, 'Projeção', ['ministerio_pai_id' => $this->midia]);
    $this->paulo = criarMembroComConta($this->org, $this->sede, 'Paulo');
    $this->cargo = criarCargo($this->org, $this->midia, pessoaId: $this->paulo['pessoa']);
    $this->incluir = fn (int $pessoa, ?int $ministerio = null) => $this->postJson(rotaDaLideranca($ministerio ?? $this->midia, '/membros'), ['pessoa' => uuidDe('pessoas', $pessoa)]);
    $this->criarFuncao = fn (string $nome, array $dados = []) => $this->postJson(rotaDaLideranca($this->midia, '/funcoes'), ['nome' => $nome, ...$dados]);
    entrarComoMembro($this->paulo);
});

it('o líder cria, altera, ordena e desativa funções', function (): void {
    $camera = ($this->criarFuncao)('Câmera', ['descricao' => 'Opera a câmera', 'qtd_padrao' => 2, 'icone' => 'videocam', 'roteiro' => "Ligar\nTestar", 'chegada_min' => 45])
        ->assertCreated()
        ->assertJsonPath('data.qtd_padrao', 2)->assertJsonPath('data.icone', 'videocam')->assertJsonPath('data.roteiro', "Ligar\nTestar")
        ->assertJsonPath('data.chegada_min', 45)->assertJsonPath('data.ativa', true)
        ->json('data.uuid');
    $som = ($this->criarFuncao)('Som')->assertCreated()->assertJsonPath('data.qtd_padrao', 1)->assertJsonPath('data.chegada_min', null)->json('data.uuid');

    $this->getJson(rotaDaLideranca($this->midia, '/funcoes'))->assertOk()->assertJsonPath('data.*.uuid', [$camera, $som]);
    $this->putJson(rotaDaLideranca($this->midia, '/funcoes/ordem'), ['funcoes' => [$som, $camera]])->assertOk()->assertJsonPath('data.*.uuid', [$som, $camera]);
    $this->putJson(rotaDaLideranca($this->midia, "/funcoes/{$camera}"), ['nome' => 'Câmera 1', 'ativa' => false])->assertOk()
        ->assertJsonPath('data.nome', 'Câmera 1')->assertJsonPath('data.ativa', false)->assertJsonPath('data.roteiro', null);
    $this->getJson(rotaDaLideranca($this->midia, '/funcoes'))->assertOk()
        ->assertJsonPath('data.*.nome', ['Som', 'Câmera 1'])->assertJsonPath('data.*.ativa', [true, false]);
});

it('valida a função e a ordem', function (array $dados, string $campo): void {
    $this->postJson(rotaDaLideranca($this->midia, '/funcoes'), ['nome' => 'Som', ...$dados])->assertUnprocessable()->assertJsonValidationErrors([$campo]);
})->with([
    [['nome' => 'S'], 'nome'],
    [['qtd_padrao' => 0], 'qtd_padrao'],
    [['chegada_min' => -5], 'chegada_min'],
    [['icone' => 'Ícone <b>'], 'icone'],
]);

it('a ordem precisa trazer todas as funções do ministério, uma vez', function (): void {
    $som = ($this->criarFuncao)('Som')->json('data.uuid');
    $luz = ($this->criarFuncao)('Luz')->json('data.uuid');
    $deOutro = $this->postJson(rotaDaLideranca($this->projecao, '/funcoes'), ['nome' => 'Slides'])->json('data.uuid');

    foreach ([[$som], [$som, $luz, $deOutro], [$som, $deOutro]] as $ordem) {
        $this->putJson(rotaDaLideranca($this->midia, '/funcoes/ordem'), ['funcoes' => $ordem])->assertUnprocessable()->assertJsonValidationErrors(['funcoes' => 'funcoes_divergentes']);
    }
    $this->putJson(rotaDaLideranca($this->midia, '/funcoes/ordem'), ['funcoes' => [$som, $som]])->assertUnprocessable();
    $this->putJson(rotaDaLideranca($this->midia, "/funcoes/{$deOutro}"), ['nome' => 'Slides'])->assertNotFound()->assertJsonPath('codigo', 'funcao_inexistente');
});

it('o delegado não mexe em funções nem em membros', function (): void {
    $fernando = criarMembroComConta($this->org, $this->sede, 'Fernando');
    $membro = uuidDe('membros_ministerio', criarMembroDoMinisterio($this->org, $this->midia, $fernando['pessoa']));
    criarDelegacao($this->org, $this->midia, $fernando['pessoa']);
    $funcao = ($this->criarFuncao)('Som')->json('data.uuid');
    entrarComoMembro($fernando);

    foreach ([
        ['GET', '/funcoes', []],
        ['POST', '/funcoes', ['nome' => 'Luz']],
        ['PUT', "/funcoes/{$funcao}", ['nome' => 'Luz']],
        ['PUT', '/funcoes/ordem', ['funcoes' => [$funcao]]],
        ['GET', '/membros', []],
        ['POST', '/membros', ['pessoa' => $this->paulo['uuid']]],
        ['DELETE', "/membros/{$membro}", []],
        ['PUT', "/membros/{$membro}/habilidades", ['habilidades' => []]],
        ['GET', "/membros/{$membro}/regras", []],
        ['PUT', "/membros/{$membro}/regras", []],
    ] as [$metodo, $caminho, $dados]) {
        $this->json($metodo, rotaDaLideranca($this->midia, $caminho), $dados)->assertForbidden()->assertJsonPath('codigo', 'capacidade_de_lider');
    }
});

it('o líder inclui Pessoa sem conta, até de outra igreja, e remove', function (): void {
    $rita = criarPessoa($this->org, criarIgreja($this->org, 'Norte'), ['nome' => 'Rita']);

    $membro = ($this->incluir)($rita)->assertCreated()->assertJsonPath('data.pessoa.nome', 'Rita')->assertJsonPath('data.habilidades', [])->json('data.uuid');
    ($this->incluir)($rita)->assertOk()->assertJsonPath('data.uuid', $membro);
    $this->getJson(rotaDaLideranca($this->midia, '/membros'))->assertOk()->assertJsonPath('data.*.uuid', [$membro]);

    $this->deleteJson(rotaDaLideranca($this->projecao, "/membros/{$membro}"))->assertNotFound()->assertJsonPath('codigo', 'membro_inexistente');
    $this->deleteJson(rotaDaLideranca($this->midia, "/membros/{$membro}"))->assertNoContent();
    $this->deleteJson(rotaDaLideranca($this->midia, "/membros/{$membro}"))->assertNotFound();
    $this->getJson(rotaDaLideranca($this->midia, '/membros'))->assertOk()->assertJsonPath('data', []);
    // O histórico fica: voltar abre outra participação.
    expect(DB::connection('pgsql_dono')->table('membros_ministerio')->whereNotNull('ate')->count())->toBe(1)
        ->and(($this->incluir)($rita)->assertCreated()->json('data.uuid'))->not->toBe($membro);
});

it('não inclui Pessoa de outra organização nem da lixeira', function (): void {
    $outra = criarOrganizacao('Outra');
    foreach ([criarPessoa($outra, criarIgreja($outra)), criarPessoa($this->org, $this->sede, ['excluida_em' => now()])] as $pessoa) {
        ($this->incluir)($pessoa)->assertUnprocessable()->assertJsonValidationErrors(['pessoa' => 'pessoa_inexistente']);
    }
});

it('não remove quem ocupa cargo do ministério', function (): void {
    $membro = ($this->incluir)($this->paulo['pessoa'])->json('data.uuid');

    $this->deleteJson(rotaDaLideranca($this->midia, "/membros/{$membro}"))->assertUnprocessable()->assertJsonPath('codigo', 'membro_ocupa_cargo');
});

it('remover o membro retira as delegações que dependiam disso', function (): void {
    $fernando = criarMembroComConta($this->org, $this->sede, 'Fernando');
    $membro = ($this->incluir)($fernando['pessoa'])->json('data.uuid');
    $iluminacao = criarMinisterio($this->org, $this->sede, 'Iluminação', ['ministerio_pai_id' => $this->midia]);
    criarMembroDoMinisterio($this->org, $iluminacao, $fernando['pessoa']);
    foreach ([$this->midia, $this->projecao, $iluminacao] as $ministerio) {
        criarDelegacao($this->org, $ministerio, $fernando['pessoa']);
    }

    $this->deleteJson(rotaDaLideranca($this->midia, "/membros/{$membro}"))->assertNoContent();

    // Na Iluminação ele continua membro direto.
    expect(DB::connection('pgsql_dono')->table('delegacoes_escala')->whereNull('retirada_em')->pluck('ministerio_id')->all())->toBe([$iluminacao])
        ->and(auditoria('ministerio.delegacao_retirada'))->toHaveCount(2);
});

it('marca o que cada membro sabe, como apto ou aprendiz', function (): void {
    $som = ($this->criarFuncao)('Som')->json('data.uuid');
    $luz = ($this->criarFuncao)('Luz')->json('data.uuid');
    $deOutro = $this->postJson(rotaDaLideranca($this->projecao, '/funcoes'), ['nome' => 'Slides'])->json('data.uuid');
    $membro = ($this->incluir)(criarPessoa($this->org, $this->sede))->json('data.uuid');
    $rota = rotaDaLideranca($this->midia, "/membros/{$membro}/habilidades");

    $this->putJson($rota, ['habilidades' => [['funcao' => $som, 'nivel' => 'apta'], ['funcao' => $luz, 'nivel' => 'aprendiz']]])->assertOk()
        ->assertJsonPath('data.habilidades', [['funcao' => $som, 'nivel' => 'apta'], ['funcao' => $luz, 'nivel' => 'aprendiz']]);
    $this->putJson($rota, ['habilidades' => [['funcao' => $luz, 'nivel' => 'apta']]])->assertOk();
    $this->getJson(rotaDaLideranca($this->midia, '/membros'))->assertJsonPath('data.0.habilidades', [['funcao' => $luz, 'nivel' => 'apta']]);

    $this->putJson($rota, ['habilidades' => [['funcao' => $deOutro, 'nivel' => 'apta']]])->assertUnprocessable()->assertJsonValidationErrors(['habilidades' => 'funcao_inexistente']);
    $this->putJson($rota, ['habilidades' => [['funcao' => $som, 'nivel' => 'mestre']]])->assertUnprocessable()->assertJsonValidationErrors(['habilidades.0.nivel']);
    $this->putJson($rota, ['habilidades' => [['funcao' => $som, 'nivel' => 'apta'], ['funcao' => $som, 'nivel' => 'aprendiz']]])->assertUnprocessable();
    $this->putJson($rota, ['habilidades' => []])->assertOk()->assertJsonPath('data.habilidades', []);
});

it('lista nome, foto e aniversário da ficha, sem copiar', function (): void {
    Storage::fake('arquivos');
    $rita = criarPessoa($this->org, $this->sede, ['nome' => 'Rita', 'nascimento' => '1990-05-14', 'foto_path' => 'fotos/rita.webp']);
    $leo = criarPessoa($this->org, $this->sede, ['nome' => 'Léo', 'nascimento' => now()->subYears(12)->toDateString()]);
    ($this->incluir)($rita);
    ($this->incluir)($leo);
    DB::connection('pgsql_dono')->table('pessoas')->where('id', $rita)->update(['nome' => 'Rita Souza']);

    $membros = $this->getJson(rotaDaLideranca($this->midia, '/membros'))->assertOk()->json('data');

    expect(array_column(array_column($membros, 'pessoa'), 'nome'))->toBe(['Léo', 'Rita Souza'])
        ->and($membros[1]['pessoa']['aniversario'])->toBe('05-14')
        ->and($membros[1]['pessoa']['foto_url'])->toContain('rita.webp')
        ->and(json_encode($membros))->not->toContain('1990')
        // Menor sem autorização do responsável registrada: o aniversário não aparece (RN-20).
        ->and($membros[0]['pessoa']['aniversario'])->toBeNull();
});

it('o número de consultas da lista não cresce com os membros', function (): void {
    $contar = fn (): int => count(sqlDe(fn () => $this->getJson(rotaDaLideranca($this->midia, '/membros'))->assertOk()));
    ($this->incluir)(criarPessoa($this->org, $this->sede));
    $contar();
    $comUm = $contar();
    foreach (range(1, 4) as $i) {
        criarMembroDoMinisterio($this->org, $this->midia, criarPessoa($this->org, $this->sede));
    }

    expect($contar())->toBeLessThanOrEqual($comUm);
});

it('ExibicaoDaPessoa diz se é menor e se o responsável autorizou', function (): void {
    $maior = criarPessoa($this->org, $this->sede, ['nascimento' => now()->subYears(18)->toDateString()]);
    $menor = criarPessoa($this->org, $this->sede, ['nascimento' => now()->subYears(18)->addDay()->toDateString()]);
    $semData = criarPessoa($this->org, $this->sede);
    $naLixeira = criarPessoa($this->org, $this->sede, ['excluida_em' => now()]);

    $pessoas = noContexto($this->org, null, fn (): array => app(ExibicaoDaPessoa::class)->de([$maior, $menor, $semData, $naLixeira]));

    expect(array_keys($pessoas))->toEqualCanonicalizing([$maior, $menor, $semData])
        ->and($pessoas[$maior]->menorDeIdade)->toBeFalse()
        ->and($pessoas[$maior]->aniversarioParaEquipe())->toBe($pessoas[$maior]->aniversario)
        ->and($pessoas[$menor]->menorDeIdade)->toBeTrue()
        ->and($pessoas[$menor]->responsavelAutorizou)->toBeFalse()
        ->and($pessoas[$menor]->aniversarioParaEquipe())->toBeNull()
        ->and($pessoas[$semData]->aniversario)->toBeNull();
});

it('a secretaria inclui, lista e remove membros das igrejas dela', function (): void {
    $norte = criarIgreja($this->org, 'Norte');
    $recepcao = uuidDe('ministerios', criarMinisterio($this->org, $norte, 'Recepção'));
    $rota = '/api/v1/painel/ministerios/'.uuidDe('ministerios', $this->midia).'/membros';
    $rita = ['pessoa' => uuidDe('pessoas', criarPessoa($this->org, $this->sede, ['nome' => 'Rita']))];
    entrarNoPainel($this->org, $this->sede, [Permissao::MinisteriosMembrosGerir], 'igreja', $this->sede);

    $membro = $this->postJson($rota, $rita)->assertCreated()->json('data.uuid');
    $this->getJson($rota)->assertOk()->assertJsonPath('data.*.pessoa.nome', ['Rita']);
    $this->deleteJson("{$rota}/{$membro}")->assertNoContent();
    $this->getJson("/api/v1/painel/ministerios/{$recepcao}/membros")->assertNotFound()->assertJsonPath('codigo', 'ministerio_inexistente');
    $this->postJson("/api/v1/painel/ministerios/{$recepcao}/membros", $rita)->assertNotFound();

    entrarNoPainel($this->org, $this->sede, [Permissao::MinisteriosGerir]);
    $this->getJson($rota)->assertForbidden()->assertJsonPath('codigo', 'authz.denied');
    $this->postJson($rota, $rita)->assertForbidden();
    $this->deleteJson("{$rota}/{$membro}")->assertForbidden();
});
