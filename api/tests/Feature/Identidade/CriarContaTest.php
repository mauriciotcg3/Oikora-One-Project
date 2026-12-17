<?php

use App\Modules\Avisos\Infrastructure\Canais\MetaWhatsApp\MetaWhatsAppFalso;
use App\Modules\Avisos\Infrastructure\Canais\Postmark\PostmarkFalso;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;

/** Auto-cadastro, sem convite (OIK-SPEC-0006 T-11; OIK-ADR-0003 §4, §6). */
beforeEach(function (): void {
    Http::fake(['api.pwnedpasswords.com/*' => Http::response(substr(strtoupper(sha1('senha-vazada-123')), 5).':42')]);
});

function criarContaPelaApi(array $dados = []): TestResponse
{
    return test()->postJson('/api/v1/auth/contas', ['contato' => 'Ana@Exemplo.test ', 'senha' => 'senha-bem-forte-9', 'senha_confirmation' => 'senha-bem-forte-9', ...$dados]);
}

function contasGravadas(): int
{
    return DB::connection('pgsql_dono')->table('contas')->count();
}

it('cria a conta com e-mail, entra e manda o código de verificação', function (): void {
    capturarLog();
    $resposta = criarContaPelaApi()->assertCreated()->assertJsonPath('data.contato', 'email');
    comSessao(cookieDaSessao($resposta));

    $this->getJson('/api/v1/me')->assertOk()
        ->assertJsonPath('data.conta.email', 'ana@exemplo.test')
        ->assertJsonPath('data.conta.email_verificado', false)
        ->assertJsonPath('data.organizacoes', [])
        ->assertJsonPath('data.autorizacao.capacidades', []);
    $this->postJson('/api/v1/conta/verificacao/email/confirmar', ['codigo' => collect(app(PostmarkFalso::class)->enviados)->last()->codigo])->assertNoContent();
    $this->getJson('/api/v1/me')->assertJsonPath('data.conta.email_verificado', true);
    expect(conteudoDoLog())->not->toContain('exemplo.test');
});

it('cria a conta com celular e manda o código por WhatsApp', function (): void {
    $resposta = criarContaPelaApi(['contato' => '(11) 98765-4321'])->assertCreated()->assertJsonPath('data.contato', 'celular');
    comSessao(cookieDaSessao($resposta));

    $this->getJson('/api/v1/me')->assertJsonPath('data.conta.celular', '+5511987654321')->assertJsonPath('data.conta.email', null);
    expect(app(MetaWhatsAppFalso::class)->enviados)->toHaveCount(1);
});

it('a conta nova não entra na área do membro, mas pede vínculo', function (): void {
    $igreja = criarIgreja(criarOrganizacao());
    comSessao(cookieDaSessao(criarContaPelaApi()->assertCreated()));

    $this->getJson('/api/v1/membro/sessao')->assertForbidden()->assertJsonPath('codigo', 'sem_acesso_membro');
    $this->postJson('/api/v1/conta/pedidos-vinculo', ['igreja' => uuidDe('igrejas', $igreja), 'nome' => 'Ana', 'nascimento' => '1995-01-10'])->assertCreated();
});

it('recusa contato e senha inválidos', function (array $dados, string $campo): void {
    criarContaPelaApi($dados)->assertUnprocessable()->assertJsonValidationErrors([$campo]);

    expect(contasGravadas())->toBe(0);
})->with([
    'sem contato' => [['contato' => ''], 'contato'],
    'nem e-mail nem celular' => [['contato' => 'ana'], 'contato'],
    'e-mail malformado' => [['contato' => 'ana@'], 'contato'],
    'telefone fixo' => [['contato' => '(11) 3333-4444'], 'contato'],
    'senha curta' => [['senha' => 'curta', 'senha_confirmation' => 'curta'], 'senha'],
    'senha vazada' => [['senha' => 'senha-vazada-123', 'senha_confirmation' => 'senha-vazada-123'], 'senha'],
    'confirmação diferente' => [['senha_confirmation' => 'outra-senha-9'], 'senha'],
]);

it('contato em uso não cria conta, não entra e não confirma que a conta existe', function (string $contato): void {
    criarConta(['email' => 'ana@exemplo.test']);

    $resposta = criarContaPelaApi(['contato' => $contato])->assertUnprocessable()->assertJsonValidationErrors(['contato' => 'conta_nao_criada']);

    expect(contasGravadas())->toBe(1)
        ->and($resposta->content())->not->toContain('existe')->not->toContain('em uso')
        ->and(app(PostmarkFalso::class)->enviados)->toBe([]);
    $this->getJson('/api/v1/me')->assertUnauthorized();
})->with(['ANA@exemplo.test', '+55 11 98765-4321']);

it('limita os pedidos por contato e por IP', function (): void {
    config(['oikora.cadastro.pedidos_por_identificador' => 2, 'oikora.cadastro.pedidos_por_ip' => 3]);
    criarConta(['email' => 'ana@exemplo.test']);

    criarContaPelaApi()->assertUnprocessable();
    criarContaPelaApi()->assertUnprocessable();
    criarContaPelaApi()->assertTooManyRequests()->assertJsonPath('codigo', 'muitas_tentativas');
    novoNavegador();
    criarContaPelaApi(['contato' => 'bia@exemplo.test'])->assertCreated();
    novoNavegador();
    criarContaPelaApi(['contato' => 'caio@exemplo.test'])->assertTooManyRequests();
});

it('quem já entrou não cria outra conta', function (): void {
    logado();

    criarContaPelaApi()->assertConflict()->assertJsonPath('codigo', 'ja_autenticado');
});
