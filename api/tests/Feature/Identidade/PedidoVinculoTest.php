<?php

use App\Modules\Autorizacao\Domain\Permissao;
use App\Modules\Avisos\Infrastructure\Canais\Postmark\PostmarkFalso;
use App\Modules\Identidade\Contracts\AcessosDaOrganizacao;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

/** Pedido de vínculo à igreja (OIK-SPEC-0006 T-05; OIK-ADR-0003 §6, §12; OIK-ADR-0019 §1). */
const ROTA_PEDIDOS = '/api/v1/conta/pedidos-vinculo';
const ROTA_PEDIDOS_PAINEL = '/api/v1/painel/pedidos-vinculo';

beforeEach(function (): void {
    // Dentro da janela diurna dos avisos de serviço.
    $this->travelTo(Carbon::now('America/Sao_Paulo')->setTime(10, 0));
    $this->org = criarOrganizacao('Igreja Central');
    $this->sede = criarIgreja($this->org, 'Sede Jardim América');
    $this->outra = criarIgreja($this->org, 'Congregação Norte');
    $this->conta = criarContaVerificada();
});

function pedirVinculo(int $igrejaId, array $dados = []): TestResponse
{
    return test()->postJson(ROTA_PEDIDOS, [
        'igreja' => uuidDe('igrejas', $igrejaId),
        'nome' => ' Maria  das Dores ',
        'nascimento' => '1990-05-20',
        'mensagem' => 'Sirvo na recepção.',
        ...$dados,
    ]);
}

/** Entra na conta da Maria, pede o vínculo e devolve o uuid do pedido. */
function pedidoDaMaria(int $igrejaId, array $dados = []): string
{
    novoNavegador();
    logarNaConta();

    return pedirVinculo($igrejaId, $dados)->assertCreated()->json('data.id');
}

function pedidoNoBanco(string $uuid): object
{
    return DB::connection('pgsql_dono')->table('pedidos_vinculo')->where('uuid', $uuid)->first();
}

function entrarNaAreaDoMembro(): TestResponse
{
    novoNavegador();
    logarNaConta();

    return test()->getJson('/api/v1/membro/sessao');
}

it('busca igrejas sem sessão e devolve só nome, cidade e identificador público', function (): void {
    criarIgreja(criarOrganizacao('Outra denominação'), 'Jardim das Flores');

    $igrejas = $this->getJson('/api/v1/igrejas/busca?q=JARDIM')->assertOk()->json('data');

    expect(array_column($igrejas, 'nome'))->toBe(['Jardim das Flores', 'Sede Jardim América'])
        ->and(array_keys($igrejas[0]))->toBe(['id', 'nome', 'cidade'])
        ->and($igrejas[1]['id'])->toBe(uuidDe('igrejas', $this->sede));
});

it('separa igrejas de mesmo nome pela cidade', function (): void {
    foreach (['Maringá', 'Londrina', null] as $cidade) {
        $igreja = criarIgreja(criarOrganizacao('Rede '.($cidade ?? 'sem cidade')), 'Igreja Esperança');
        DB::connection('pgsql_dono')->table('igrejas')->where('id', $igreja)->update(['cidade' => $cidade]);
    }

    $this->getJson('/api/v1/igrejas/busca?q=esperanca')->assertOk()
        ->assertJsonPath('data.*.nome', array_fill(0, 3, 'Igreja Esperança'))
        ->assertJsonPath('data.*.cidade', ['Londrina', 'Maringá', null]);
});

it('acha a igreja sem acento e não trata curinga como busca', function (): void {
    $this->getJson('/api/v1/igrejas/busca?q='.urlencode('congregacao'))->assertOk()->assertJsonPath('data.*.nome', ['Congregação Norte']);
    $this->getJson('/api/v1/igrejas/busca?q='.urlencode('%%%'))->assertOk()->assertJsonPath('data', []);
    $this->getJson('/api/v1/igrejas/busca?q=ab')->assertUnprocessable();
});

it('recusa pedido para igreja que não existe', function (): void {
    logarNaConta();

    $this->postJson(ROTA_PEDIDOS, ['igreja' => (string) Str::uuid(), 'nome' => 'Maria', 'nascimento' => '1990-05-20'])
        ->assertUnprocessable()->assertJsonValidationErrors(['igreja' => 'igreja_inexistente']);
});

it('limita a busca pública por IP', function (): void {
    foreach (range(1, 30) as $vez) {
        $this->getJson('/api/v1/igrejas/busca?q=jardim')->assertOk();
    }

    $this->getJson('/api/v1/igrejas/busca?q=jardim')->assertTooManyRequests();
});

it('pede o vínculo com a organização derivada da igreja e mostra o próprio pedido', function (): void {
    capturarLog();
    $uuid = pedidoDaMaria($this->sede, ['organizacao' => uuidDe('organizacoes', criarOrganizacao('Intrusa'))]);

    $pedido = pedidoNoBanco($uuid);
    expect((int) $pedido->organizacao_id)->toBe($this->org)
        ->and((int) $pedido->igreja_id)->toBe($this->sede)
        ->and((int) $pedido->conta_id)->toBe($this->conta)
        ->and($pedido->nome)->toBe('Maria das Dores')
        ->and($pedido->estado)->toBe('pendente')
        ->and(collect(linhasDoLog())->pluck('mensagem'))->toContain('membro.vinculo_pedido')
        ->and(conteudoDoLog())->not->toContain('Dores');

    $this->getJson(ROTA_PEDIDOS)->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $uuid)
        ->assertJsonPath('data.0.estado', 'pendente')
        ->assertJsonPath('data.0.igreja.nome', 'Sede Jardim América')
        ->assertJsonPath('data.0.motivo', null);
});

it('recusa o segundo pedido pendente na mesma organização, mas aceita em outra', function (): void {
    pedidoDaMaria($this->sede);

    pedirVinculo($this->outra)->assertConflict()->assertJsonPath('codigo', 'pedido_pendente');
    pedirVinculo(criarIgreja(criarOrganizacao('Outra'), 'Sede'))->assertCreated();
});

it('recusa pedido de quem já tem acesso, sem sessão ou com dados inválidos', function (): void {
    $this->postJson(ROTA_PEDIDOS, [])->assertUnauthorized();
    $this->getJson(ROTA_PEDIDOS)->assertUnauthorized();

    logarNaConta();
    pedirVinculo($this->sede, ['nascimento' => now()->addDay()->toDateString()])->assertUnprocessable()->assertJsonValidationErrors('nascimento');
    pedirVinculo($this->sede, ['nome' => 'M'])->assertUnprocessable()->assertJsonValidationErrors('nome');
    pedirVinculo($this->sede, ['mensagem' => str_repeat('a', 501)])->assertUnprocessable()->assertJsonValidationErrors('mensagem');

    criarAcesso($this->org, $this->conta, criarPessoa($this->org, $this->sede));
    pedirVinculo($this->sede)->assertConflict()->assertJsonPath('codigo', 'ja_vinculado');
});

it('não vê os pedidos de outra conta', function (): void {
    pedidoDaMaria($this->sede);
    criarContaVerificada(['email' => 'joao@exemplo.test', 'celular' => '+5511911112222']);
    novoNavegador();
    comSessao(cookieDaSessao(entrarCom('joao@exemplo.test')->assertNoContent()));

    $this->getJson(ROTA_PEDIDOS)->assertOk()->assertJsonPath('data', []);
});

it('nega a área do membro enquanto o pedido está pendente', function (): void {
    pedidoDaMaria($this->sede);

    $this->getJson('/api/v1/membro/sessao')->assertForbidden()->assertJsonPath('codigo', 'sem_acesso_membro');
});

it('lista os pedidos da igreja com sugestões por nome, e-mail e telefone', function (): void {
    $porNome = criarPessoa($this->org, $this->sede, ['nome' => 'Maria das Dores']);
    $porEmail = criarPessoa($this->org, $this->sede, ['nome' => 'Dona Lia']);
    criarContato($this->org, $porEmail, 'email', 'maria@exemplo.test');
    $porCelular = criarPessoa($this->org, $this->sede, ['nome' => 'Dona Nice']);
    criarContato($this->org, $porCelular, 'celular', '+5511987654321');
    criarPessoa($this->org, $this->sede, ['nome' => 'Pedro Alves']);
    criarPessoa($this->org, $this->outra, ['nome' => 'Maria das Dores']);
    criarPessoa($this->org, $this->sede, ['nome' => 'Maria das Dores', 'excluida_em' => now()]);
    $uuid = pedidoDaMaria($this->sede);
    entrarNoPainel($this->org, $this->sede, [Permissao::VinculosDecidir], 'igreja', $this->sede);

    $resposta = $this->getJson(ROTA_PEDIDOS_PAINEL)->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.uuid', $uuid)
        ->assertJsonPath('data.0.nome', 'Maria das Dores')
        ->assertJsonPath('data.0.nascimento', '1990-05-20')
        ->assertJsonPath('data.0.mensagem', 'Sirvo na recepção.')
        ->assertJsonPath('data.0.contatos.email', 'maria@exemplo.test')
        ->assertJsonPath('data.0.contatos.celular', '+5511987654321')
        ->assertJsonPath('data.0.contatos.email_verificado', true)
        ->assertJsonPath('meta.total', 1);

    $sugestoes = collect($resposta->json('data.0.sugestoes'))->keyBy('uuid');
    expect($sugestoes->keys()->all())->toEqualCanonicalizing([uuidDe('pessoas', $porNome), uuidDe('pessoas', $porEmail), uuidDe('pessoas', $porCelular)])
        ->and($sugestoes[uuidDe('pessoas', $porNome)]['motivos'])->toBe(['nome'])
        ->and($sugestoes[uuidDe('pessoas', $porEmail)]['motivos'])->toBe(['email'])
        ->and($sugestoes[uuidDe('pessoas', $porCelular)]['motivos'])->toBe(['celular'])
        ->and($sugestoes[uuidDe('pessoas', $porNome)]['tem_conta'])->toBeFalse();
});

/** Pedido pendente de uma conta nova, direto no banco. */
function pedidoPendenteDe(string $nome, int $organizacaoId, int $igrejaId, int $numero): string
{
    $conta = criarContaVerificada(['email' => "conta{$numero}@exemplo.test", 'celular' => '+55119000000'.str_pad((string) $numero, 2, '0', STR_PAD_LEFT)]);

    return uuidDe('pedidos_vinculo', inserirComoDono('pedidos_vinculo', [
        'organizacao_id' => $organizacaoId, 'igreja_id' => $igrejaId, 'conta_id' => $conta,
        'nome' => $nome, 'nascimento' => '1990-05-20', 'estado' => 'pendente',
    ]));
}

it('busca as sugestões da página numa consulta só, qualquer que seja a quantidade de pedidos', function (): void {
    pedidoPendenteDe('Pessoa Um', $this->org, $this->sede, 1);
    entrarNoPainel($this->org, $this->sede, [Permissao::VinculosDecidir]);
    $listar = fn (int $quantos): array => sqlDe(fn () => $this->getJson(ROTA_PEDIDOS_PAINEL)->assertOk()->assertJsonCount($quantos, 'data'));
    $this->getJson(ROTA_PEDIDOS_PAINEL)->assertOk();

    $comUm = $listar(1);
    foreach (range(2, 12) as $numero) {
        pedidoPendenteDe("Pessoa {$numero}", $this->org, $this->sede, $numero);
    }
    capturarLog();
    $comDoze = $listar(12);

    $porSemelhanca = array_filter($comDoze, fn (string $sql): bool => str_contains($sql, 'similarity('));
    expect($porSemelhanca)->toHaveCount(1)
        ->and(count($comDoze))->toBe(count($comUm));

    $log = collect(linhasDoLog())->firstWhere('mensagem', 'membro.vinculo_sugestoes')['contexto'];
    expect($log['count'])->toBe(12)
        ->and($log)->toHaveKey('duration_ms')
        ->and(conteudoDoLog())->not->toContain('Pessoa 2');
});

it('separa as sugestões por pedido e por igreja, com no máximo 5 em cada', function (): void {
    $daSede = [];
    foreach (range(1, 6) as $vez) {
        $daSede[] = uuidDe('pessoas', criarPessoa($this->org, $this->sede, ['nome' => 'Maria das Dores']));
    }
    $joao = uuidDe('pessoas', criarPessoa($this->org, $this->sede, ['nome' => 'João Batista']));
    $daOutra = uuidDe('pessoas', criarPessoa($this->org, $this->outra, ['nome' => 'Maria das Dores']));
    $outraOrg = criarOrganizacao('Outra denominação');
    criarPessoa($outraOrg, criarIgreja($outraOrg, 'Sede'), ['nome' => 'Maria das Dores']);

    $mariaSede = pedidoPendenteDe('Maria das Dores', $this->org, $this->sede, 1);
    $joaoSede = pedidoPendenteDe('João Batista', $this->org, $this->sede, 2);
    $mariaOutra = pedidoPendenteDe('Maria das Dores', $this->org, $this->outra, 3);
    $semParecida = pedidoPendenteDe('Zuleica Quaresma', $this->org, $this->sede, 4);
    entrarNoPainel($this->org, $this->sede, [Permissao::VinculosDecidir]);

    $pedidos = collect($this->getJson(ROTA_PEDIDOS_PAINEL)->assertOk()->json('data'))
        ->mapWithKeys(fn (array $pedido): array => [$pedido['uuid'] => array_column($pedido['sugestoes'], 'uuid')]);

    expect($pedidos[$mariaSede])->toBe(array_slice($daSede, 0, 5))
        ->and($pedidos[$joaoSede])->toBe([$joao])
        ->and($pedidos[$mariaOutra])->toBe([$daOutra])
        ->and($pedidos[$semParecida])->toBe([]);
});

it('não sugere nem copia para a ficha um contato que a conta não verificou', function (): void {
    DB::connection('pgsql_dono')->table('contas')->where('id', $this->conta)->update(['email_verificado_em' => null]);
    criarContato($this->org, criarPessoa($this->org, $this->sede, ['nome' => 'Dona Lia']), 'email', 'maria@exemplo.test');
    $uuid = pedidoDaMaria($this->sede);
    entrarNoPainel($this->org, $this->sede, [Permissao::VinculosDecidir]);

    $this->getJson(ROTA_PEDIDOS_PAINEL)->assertOk()
        ->assertJsonPath('data.0.contatos.email_verificado', false)
        ->assertJsonPath('data.0.sugestoes', []);

    $pessoa = $this->postJson(ROTA_PEDIDOS_PAINEL."/{$uuid}/criar")->assertOk()->json('data.pessoa.uuid');
    $contatos = DB::connection('pgsql_dono')->table('pessoa_contatos as c')->join('pessoas as p', 'p.id', '=', 'c.pessoa_id')
        ->where('p.uuid', $pessoa)->pluck('c.valor', 'c.tipo')->all();
    expect($contatos)->toBe(['celular' => '+5511987654321']);
});

it('liga a uma Pessoa existente: acesso, aviso, auditoria e área do membro aberta', function (): void {
    $pessoa = criarPessoa($this->org, $this->sede, ['nome' => 'Maria das Dores']);
    $uuid = pedidoDaMaria($this->sede);
    $secretaria = entrarNoPainel($this->org, $this->sede, [Permissao::VinculosDecidir], 'igreja', $this->sede);
    capturarLog();

    $this->postJson(ROTA_PEDIDOS_PAINEL."/{$uuid}/ligar", ['pessoa' => uuidDe('pessoas', $pessoa)])->assertOk()
        ->assertJsonPath('data.estado', 'aprovado');

    $acesso = DB::connection('pgsql_dono')->table('acessos')->where('conta_id', $this->conta)->first();
    $pedido = pedidoNoBanco($uuid);
    $aviso = DB::connection('pgsql_dono')->table('avisos')->where('tipo', 'servico.vinculo_decidido')->sole();
    $evento = auditoria('membro.vinculo_aprovado');

    expect((int) $acesso->pessoa_id)->toBe($pessoa)
        ->and($acesso->origem)->toBe('pedido_vinculo')
        ->and($pedido->estado)->toBe('aprovado')
        ->and((int) $pedido->acesso_id)->toBe((int) $acesso->id)
        ->and((int) $pedido->decidido_por_acesso_id)->toBe($secretaria['acesso'])
        ->and((int) $aviso->conta_id)->toBe($this->conta)
        ->and($evento)->toHaveCount(1)
        ->and($evento[0]->metadados)->toEqual(['pessoa_id' => uuidDe('pessoas', $pessoa), 'pedido_id' => $uuid, 'pessoa_criada' => false])
        ->and(collect(linhasDoLog())->pluck('mensagem'))->toContain('membro.vinculo_aprovado');

    entrarNaAreaDoMembro()->assertOk()->assertJsonPath('data.pessoa.id', uuidDe('pessoas', $pessoa));
});

it('cria a Pessoa com os dados do pedido', function (): void {
    $uuid = pedidoDaMaria($this->sede);
    entrarNoPainel($this->org, $this->sede, [Permissao::VinculosDecidir]);

    $pessoaUuid = $this->postJson(ROTA_PEDIDOS_PAINEL."/{$uuid}/criar")->assertOk()->json('data.pessoa.uuid');

    $pessoa = DB::connection('pgsql_dono')->table('pessoas')->where('uuid', $pessoaUuid)->first();
    $evento = DB::connection('pgsql_dono')->table('eventos_linha_do_tempo')->where('pessoa_id', $pessoa->id)->sole();
    expect($pessoa->nome)->toBe('Maria das Dores')
        ->and($pessoa->nome_busca)->toBe('maria das dores')
        ->and($pessoa->nascimento)->toBe('1990-05-20')
        ->and((int) $pessoa->igreja_id)->toBe($this->sede)
        ->and($pessoa->vinculo)->toBe('visitante')
        ->and($evento->tipo)->toBe('entrada')
        ->and($evento->origem)->toBe('pedido_vinculo')
        ->and(auditoria('membro.vinculo_aprovado')[0]->metadados['pessoa_criada'])->toBeTrue();

    entrarNaAreaDoMembro()->assertOk()->assertJsonPath('data.pessoa.id', $pessoaUuid);
});

it('recusa com motivo, avisa quem pediu e deixa pedir de novo', function (): void {
    $uuid = pedidoDaMaria($this->sede);
    entrarNoPainel($this->org, $this->sede, [Permissao::VinculosDecidir]);

    $this->postJson(ROTA_PEDIDOS_PAINEL."/{$uuid}/recusar")->assertUnprocessable()->assertJsonValidationErrors('motivo');
    $this->postJson(ROTA_PEDIDOS_PAINEL."/{$uuid}/recusar", ['motivo' => 'Procure a secretaria no domingo.'])->assertOk()
        ->assertJsonPath('data.estado', 'recusado');

    // Sem acesso na organização, a RLS de `contas` esconderia o contato e o aviso nunca sairia.
    $enviados = collect(app(PostmarkFalso::class)->avisosEnviados)->pluck('destino');
    expect($enviados)->toContain('maria@exemplo.test')
        ->and(json_encode(auditoria('membro.vinculo_recusado')))->toContain($uuid)->not->toContain('domingo')
        ->and(DB::connection('pgsql_dono')->table('acessos')->where('conta_id', $this->conta)->exists())->toBeFalse();

    entrarNaAreaDoMembro()->assertForbidden();
    $this->getJson(ROTA_PEDIDOS)->assertOk()
        ->assertJsonPath('data.0.estado', 'recusado')
        ->assertJsonPath('data.0.motivo', 'Procure a secretaria no domingo.');
    pedirVinculo($this->sede)->assertCreated();
});

it('recusa Pessoa que já tem conta, inexistente ou de outra igreja', function (): void {
    $ocupada = criarPessoa($this->org, $this->sede);
    criarAcesso($this->org, criarConta(['email' => 'x@exemplo.test', 'celular' => '+5511900000009']), $ocupada);
    $deFora = criarPessoa($this->org, $this->outra);
    $uuid = pedidoDaMaria($this->sede);
    entrarNoPainel($this->org, $this->sede, [Permissao::VinculosDecidir]);

    $this->postJson(ROTA_PEDIDOS_PAINEL."/{$uuid}/ligar", ['pessoa' => uuidDe('pessoas', $ocupada)])->assertConflict()->assertJsonPath('codigo', 'pessoa_ja_tem_conta');
    $this->postJson(ROTA_PEDIDOS_PAINEL."/{$uuid}/ligar", ['pessoa' => uuidDe('pessoas', $deFora)])->assertUnprocessable()->assertJsonValidationErrors(['pessoa' => 'pessoa_inexistente']);
    $this->postJson(ROTA_PEDIDOS_PAINEL."/{$uuid}/ligar", [])->assertUnprocessable()->assertJsonValidationErrors('pessoa');
    expect(pedidoNoBanco($uuid)->estado)->toBe('pendente');
});

it('não decide duas vezes o mesmo pedido', function (): void {
    $uuid = pedidoDaMaria($this->sede);
    entrarNoPainel($this->org, $this->sede, [Permissao::VinculosDecidir]);
    $this->postJson(ROTA_PEDIDOS_PAINEL."/{$uuid}/criar")->assertOk();

    $this->postJson(ROTA_PEDIDOS_PAINEL."/{$uuid}/criar")->assertConflict()->assertJsonPath('codigo', 'pedido_ja_decidido');
    $this->postJson(ROTA_PEDIDOS_PAINEL."/{$uuid}/recusar", ['motivo' => 'Engano'])->assertConflict();
    $this->getJson(ROTA_PEDIDOS_PAINEL)->assertOk()->assertJsonPath('data', []);
    expect(DB::connection('pgsql_dono')->table('acessos')->where('conta_id', $this->conta)->count())->toBe(1);
});

it('não cria Pessoa quando a conta ganhou acesso por outro caminho', function (): void {
    $uuid = pedidoDaMaria($this->sede);
    criarAcesso($this->org, $this->conta, criarPessoa($this->org, $this->sede));
    entrarNoPainel($this->org, $this->sede, [Permissao::VinculosDecidir]);
    $antes = DB::connection('pgsql_dono')->table('pessoas')->count();

    $this->postJson(ROTA_PEDIDOS_PAINEL."/{$uuid}/criar")->assertConflict()->assertJsonPath('codigo', 'conta_ja_tem_acesso');

    expect(DB::connection('pgsql_dono')->table('pessoas')->count())->toBe($antes);
});

it('nega sem vinculos.decidir e esconde o pedido da secretaria de outra igreja', function (): void {
    $uuid = pedidoDaMaria($this->sede);

    entrarNoPainel($this->org, $this->sede, [Permissao::PessoasVer]);
    $this->getJson(ROTA_PEDIDOS_PAINEL)->assertForbidden()->assertJsonPath('codigo', 'authz.denied');
    foreach (['ligar' => ['pessoa' => uuidDe('pessoas', criarPessoa($this->org, $this->sede))], 'criar' => [], 'recusar' => ['motivo' => 'Não']] as $decisao => $dados) {
        $this->postJson(ROTA_PEDIDOS_PAINEL."/{$uuid}/{$decisao}", $dados)->assertForbidden();
    }

    entrarNoPainel($this->org, $this->outra, [Permissao::VinculosDecidir], 'igreja', $this->outra);
    $this->getJson(ROTA_PEDIDOS_PAINEL)->assertOk()->assertJsonPath('data', []);
    $this->postJson(ROTA_PEDIDOS_PAINEL."/{$uuid}/criar")->assertNotFound()->assertJsonPath('codigo', 'pedido_inexistente');
    expect(pedidoNoBanco($uuid)->estado)->toBe('pendente');
});

it('apaga os dados pessoais do pedido quando a Pessoa é removida', function (): void {
    $pessoa = criarPessoa($this->org, $this->sede);
    $uuid = pedidoDaMaria($this->sede);
    entrarNoPainel($this->org, $this->sede, [Permissao::VinculosDecidir]);
    $this->postJson(ROTA_PEDIDOS_PAINEL."/{$uuid}/ligar", ['pessoa' => uuidDe('pessoas', $pessoa)])->assertOk();

    noContexto($this->org, null, fn () => app(AcessosDaOrganizacao::class)->revogarDaPessoa($pessoa));

    $pedido = pedidoNoBanco($uuid);
    expect($pedido->nome)->toBe('Pessoa removida')
        ->and($pedido->nascimento)->toBeNull()
        ->and($pedido->mensagem)->toBeNull();
});
