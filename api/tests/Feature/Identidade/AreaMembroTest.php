<?php

use App\Modules\Identidade\Contracts\AcessoDeMembro;
use Illuminate\Support\Facades\DB;

/** Base da área do membro (OIK-SPEC-0006 T-01; OIK-ADR-0019 §2; RN-07). */
const ROTA_MEMBRO = '/api/v1/membro/sessao';

/**
 * Liga a conta a uma Pessoa da organização, sem papel nenhum.
 *
 * @return array{acesso: int, pessoa: int}
 */
function ligarComoMembro(int $contaId, int $organizacaoId, string $estado = 'ativo'): array
{
    $pessoa = criarPessoa($organizacaoId, criarIgreja($organizacaoId, 'Sede'), ['nome' => 'Maria das Dores']);

    return ['acesso' => criarAcesso($organizacaoId, $contaId, $pessoa, $estado), 'pessoa' => $pessoa];
}

function revogarAcesso(int $acessoId): void
{
    DB::connection('pgsql_dono')->table('acessos')->where('id', $acessoId)->update(['estado' => 'revogado', 'revogado_em' => now()]);
}

beforeEach(function (): void {
    $this->conta = criarContaVerificada();
    $this->org = criarOrganizacao('Igreja Central');
});

it('responde a Pessoa e a organização ativa de quem tem acesso ativo', function (): void {
    ['pessoa' => $pessoa] = ligarComoMembro($this->conta, $this->org);
    logarNaConta();

    $this->getJson(ROTA_MEMBRO)->assertOk()
        ->assertJsonPath('data.pessoa.id', uuidDe('pessoas', $pessoa))
        ->assertJsonPath('data.organizacao.id', uuidDe('organizacoes', $this->org));
});

it('entrega o nome e a cor da organização para o tema da área do membro', function (?string $cor): void {
    ligarComoMembro($this->conta, $this->org);
    DB::connection('pgsql_dono')->table('organizacoes')->where('id', $this->org)->update(['cor_primaria' => $cor]);
    logarNaConta();

    $this->getJson(ROTA_MEMBRO)->assertOk()
        ->assertJsonPath('data.organizacao.nome', 'Igreja Central')
        ->assertJsonPath('data.organizacao.cor_primaria', $cor);
})->with(['com cor' => ['#0B5A8A'], 'sem cor' => [null]]);

it('não exige elevação nem papel, e o painel continua exigindo', function (): void {
    ligarComoMembro($this->conta, $this->org);
    logarNaConta();

    $this->getJson(ROTA_MEMBRO)->assertOk();
    $this->getJson('/api/v1/painel/permissoes')->assertForbidden()->assertJsonPath('codigo', 'elevacao_necessaria');
});

it('exige sessão', function (): void {
    $this->getJson(ROTA_MEMBRO)->assertUnauthorized();
});

it('recusa a conta que nunca teve acesso', function (): void {
    logarNaConta();

    $this->getJson(ROTA_MEMBRO)->assertForbidden()->assertJsonPath('codigo', 'sem_acesso_membro');
});

it('recusa a conta que só tem acesso revogado', function (): void {
    ligarComoMembro($this->conta, $this->org, 'revogado');
    logarNaConta();

    $this->getJson(ROTA_MEMBRO)->assertForbidden()->assertJsonPath('codigo', 'sem_acesso_membro');
});

it('nega já no pedido seguinte quando o acesso é revogado', function (): void {
    ['acesso' => $acesso] = ligarComoMembro($this->conta, $this->org);
    logarNaConta();
    $this->getJson(ROTA_MEMBRO)->assertOk();

    revogarAcesso($acesso);

    $this->getJson(ROTA_MEMBRO)->assertForbidden()->assertJsonPath('codigo', 'sem_acesso_membro');
    $this->getJson(ROTA_MEMBRO)->assertForbidden()->assertJsonPath('codigo', 'sem_acesso_membro');
});

it('revogado na organização ativa, não cai sozinho na outra dentro do mesmo pedido', function (): void {
    ['acesso' => $acesso] = ligarComoMembro($this->conta, $this->org);
    $outra = criarOrganizacao('Outra');
    ligarComoMembro($this->conta, $outra);
    logarNaConta();
    $this->getJson(ROTA_MEMBRO)->assertForbidden()->assertJsonPath('codigo', 'organizacao_nao_escolhida');
    $this->putJson('/api/v1/me/organizacao-ativa', ['organizacao' => uuidDe('organizacoes', $this->org)])->assertNoContent();
    $this->getJson(ROTA_MEMBRO)->assertOk();

    revogarAcesso($acesso);

    $this->getJson(ROTA_MEMBRO)->assertForbidden()->assertJsonPath('codigo', 'sem_acesso_membro');
});

it('confere a organização esperada, como o painel', function (): void {
    ligarComoMembro($this->conta, $this->org);
    logarNaConta();

    $this->getJson(ROTA_MEMBRO, ['X-Organizacao-Esperada' => uuidDe('organizacoes', criarOrganizacao('Outra'))])
        ->assertConflict()->assertJsonPath('codigo', 'organizacao_trocada');
});

it('registra o cliente no log da requisição, sem dado pessoal', function (): void {
    ligarComoMembro($this->conta, $this->org);
    logarNaConta();
    capturarLog();

    $this->getJson(ROTA_MEMBRO, ['X-Cliente' => 'membro@1.4.0'])->assertOk();

    $linha = collect(linhasDoLog())->firstWhere('mensagem', 'membro.requisicao');
    expect($linha)->not->toBeNull()
        ->and($linha['cliente'])->toBe('membro@1.4.0')
        ->and($linha['contexto']['status'])->toBe(200)
        ->and(conteudoDoLog())->not->toContain('maria@exemplo.test')->not->toContain('87654321')->not->toContain('Maria');
});

it('registra a recusa no log com o motivo', function (): void {
    logarNaConta();
    capturarLog();

    $this->getJson(ROTA_MEMBRO, ['X-Cliente' => 'membro@1.4.0'])->assertForbidden();

    $linha = collect(linhasDoLog())->firstWhere('mensagem', 'membro.acesso_negado');
    expect($linha)->not->toBeNull()
        ->and($linha['cliente'])->toBe('membro@1.4.0')
        ->and($linha['contexto']['motivo'])->toBe('sem_acesso_membro');
});

it('só reconhece como acesso ativo o da Pessoa na organização em contexto', function (): void {
    ['pessoa' => $comAcesso] = ligarComoMembro($this->conta, $this->org);
    $igreja = criarIgreja($this->org);
    $semAcesso = criarPessoa($this->org, $igreja);
    $revogada = criarPessoa($this->org, $igreja);
    criarAcesso($this->org, criarConta(['email' => 'rev@exemplo.test', 'celular' => '+5511900000001']), $revogada, 'revogado');
    $outra = criarOrganizacao('Outra');
    ['pessoa' => $deFora] = ligarComoMembro($this->conta, $outra);

    $ativos = noContexto($this->org, null, fn (): array => array_map(
        fn (int $pessoa): bool => app(AcessoDeMembro::class)->pessoaTemAcessoAtivo($pessoa),
        [$comAcesso, $semAcesso, $revogada, $deFora],
    ));

    expect($ativos)->toBe([true, false, false, false]);
});

it('não tem membro na sessão quando não há conta autenticada', function (): void {
    ligarComoMembro($this->conta, $this->org);

    expect(noContexto($this->org, null, fn () => app(AcessoDeMembro::class)->daSessao()))->toBeNull();
});
