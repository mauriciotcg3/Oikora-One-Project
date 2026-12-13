<?php

use App\Modules\Escalas\EscalasServiceProvider;
use App\Modules\Escalas\Infrastructure\Rotina as RotinaDeEscalas;
use App\Modules\Programacao\Infrastructure\Rotina as RotinaDeProgramacao;
use App\Modules\Programacao\ProgramacaoServiceProvider;
use App\Shared\Modulos\ModuloServiceProvider;
use App\Shared\Modulos\VarreduraDeModulo;
use App\Shared\Rotinas\RodarRotinaDaOrganizacao;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Event as EventoAgendado;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Routing\Route as Rota;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Tests\Fixtures\ModuloDeTeste\Application\X\FatoDeTeste;
use Tests\Fixtures\ModuloDeTeste\Infrastructure\Rotinas\RotinaDaRaiz;
use Tests\Fixtures\ModuloDeTeste\Infrastructure\X\Rotinas\RotinaDoAssunto;

/** Esqueleto de Programação e Escalas (OIK-SPEC-0006 T-04; OIK-ADR-0018 §1–§3, §5; RN-23). */

/** Anota cada execução: organização, hora local, fuso e organização do contexto da RLS. */
final class RotinaQueAnota implements RotinaDeEscalas, RotinaDeProgramacao
{
    /** @var list<array{organizacao: int, hora: string, fuso: string, contexto: int}> */
    public static array $execucoes = [];

    public function executar(int $organizacaoId, CarbonImmutable $agora): void
    {
        self::$execucoes[] = [
            'organizacao' => $organizacaoId,
            'hora' => $agora->format('Y-m-d H:i'),
            'fuso' => $agora->timezoneName,
            'contexto' => (int) DB::scalar('select app_organizacao_atual()'),
        ];
    }
}

/** Grava e depois falha, só na organização escolhida. */
final class RotinaQueFalha implements RotinaDeEscalas, RotinaDeProgramacao
{
    public static int $falhaNa = 0;

    public function executar(int $organizacaoId, CarbonImmutable $agora): void
    {
        DB::table('igrejas')->where('organizacao_id', $organizacaoId)->update(['nome' => 'Mudou']);

        if ($organizacaoId === self::$falhaNa) {
            throw new RuntimeException('segredo: joana@exemplo.test');
        }
    }
}

/** @return list<Rota> */
function rotasDe(string $uri): array
{
    return array_values(array_filter(iterator_to_array(Route::getRoutes()), fn (Rota $rota): bool => $rota->uri() === $uri));
}

function agendado(string $comando): EventoAgendado
{
    $eventos = array_filter(app(Schedule::class)->events(), fn (EventoAgendado $e): bool => str_ends_with((string) $e->command, $comando));
    expect($eventos)->toHaveCount(1);

    return array_values($eventos)[0];
}

beforeEach(function (): void {
    RotinaQueAnota::$execucoes = [];
    RotinaQueFalha::$falhaNa = 0;
});

dataset('módulos', [
    'Escalas' => ['escalas', EscalasServiceProvider::class],
    'Programação' => ['programacao', ProgramacaoServiceProvider::class],
]);

/** O provider do módulo, lendo a pasta de fixture no lugar da pasta do módulo. */
function providerNaFixture(string $nome): ModuloServiceProvider
{
    return new class(app(), $nome) extends ModuloServiceProvider
    {
        public function __construct($app, private readonly string $modulo)
        {
            parent::__construct($app);
        }

        protected function nome(): string
        {
            return $this->modulo;
        }

        protected function varredura(): VarreduraDeModulo
        {
            return new VarreduraDeModulo(base_path('tests/Fixtures/ModuloDeTeste'), 'Tests\\Fixtures\\ModuloDeTeste');
        }
    };
}

it('registra os dois módulos, que usam a varredura', function (string $nome, string $provider): void {
    expect(app()->getProvider($provider))->toBeInstanceOf(ModuloServiceProvider::class)
        ->and(Artisan::all())->toHaveKey("{$nome}:rotinas");
})->with('módulos');

it('põe as rotas descobertas no grupo e no prefixo certos', function (): void {
    $provider = providerNaFixture('teste');
    $provider->register();
    $provider->boot();

    foreach (['api/v1/painel/teste-varredura' => 'painel', 'api/v1/membro/teste-varredura' => 'membro', 'api/v1/membro/teste-varredura-raiz' => 'membro'] as $uri => $grupo) {
        $rotas = rotasDe($uri);
        expect($rotas)->toHaveCount(1)
            ->and($rotas[0]->middleware())->toBe([$grupo]);
    }
    expect(rotasDe('api/v1/painel/teste-varredura-raiz'))->toBe([]);
});

it('liga os ouvintes descobertos ao fato que recebem', function (): void {
    $provider = providerNaFixture('teste');
    $provider->register();
    $provider->boot();

    $fato = new FatoDeTeste;
    event($fato);

    expect($fato->reacoes)->toBe(1);
});

it('descobre as rotinas na raiz e nas pastas de assunto, e ignora o resto', function (): void {
    providerNaFixture('teste')->register();

    expect(app('teste.rotinas'))->toEqualCanonicalizing([RotinaDaRaiz::class, RotinaDoAssunto::class]);
});

it('roda cada rotina uma vez por organização disponível, no fuso dela e com o contexto dela', function (string $nome): void {
    $saoPaulo = criarOrganizacao('São Paulo');
    $manaus = criarOrganizacao('Manaus');
    DB::connection('pgsql_dono')->table('organizacoes')->where('id', $manaus)->update(['fuso' => 'America/Manaus']);
    app()->instance("{$nome}.rotinas", [RotinaQueAnota::class]);
    $this->travelTo(CarbonImmutable::parse('2026-12-13 02:30:00', 'UTC'));

    $this->artisan("{$nome}:rotinas")->assertSuccessful();

    expect(RotinaQueAnota::$execucoes)->toBe([
        ['organizacao' => $saoPaulo, 'hora' => '2026-12-12 23:30', 'fuso' => 'America/Sao_Paulo', 'contexto' => $saoPaulo],
        ['organizacao' => $manaus, 'hora' => '2026-12-12 22:30', 'fuso' => 'America/Manaus', 'contexto' => $manaus],
    ]);
})->with('módulos');

it('loga a falha de uma organização, desfaz o que ela gravou e segue com as demais', function (string $nome): void {
    $comFalha = criarOrganizacao('Com falha');
    $outra = criarOrganizacao('Outra');
    criarIgreja($comFalha, 'Original');
    criarIgreja($outra, 'Original');
    RotinaQueFalha::$falhaNa = $comFalha;
    app()->instance("{$nome}.rotinas", [RotinaQueFalha::class, RotinaQueAnota::class]);
    capturarLog();

    $this->artisan("{$nome}:rotinas")->assertSuccessful();

    $falhas = array_values(array_filter(linhasDoLog(), fn (array $linha): bool => $linha['mensagem'] === "{$nome}.rotina.falhou"));
    expect($falhas)->toHaveCount(1)
        ->and($falhas[0]['contexto']['organizacao_id'])->toBe($comFalha)
        ->and($falhas[0]['contexto']['rotina'])->toBe('RotinaQueFalha')
        ->and($falhas[0]['contexto']['error'])->toBe(RuntimeException::class)
        ->and(conteudoDoLog())->not->toContain('segredo')
        ->and(array_column(RotinaQueAnota::$execucoes, 'organizacao'))->toBe([$comFalha, $outra])
        ->and(DB::connection('pgsql_dono')->table('igrejas')->orderBy('id')->pluck('nome')->all())->toBe(['Original', 'Mudou']);
})->with('módulos');

it('loga o fim de cada rotina com a duração', function (): void {
    $org = criarOrganizacao();
    app()->instance('escalas.rotinas', [RotinaQueAnota::class]);
    capturarLog();

    $this->artisan('escalas:rotinas')->assertSuccessful();

    $linha = collect(linhasDoLog())->firstWhere('mensagem', 'escalas.rotina.concluida');
    expect($linha['contexto'])->toMatchArray(['organizacao_id' => $org, 'rotina' => 'RotinaQueAnota'])
        ->and($linha['contexto'])->toHaveKey('duration_ms');
});

it('não põe nada na fila enquanto o módulo não tem rotina', function (): void {
    criarOrganizacao();
    app()->instance('escalas.rotinas', []);
    Queue::fake();

    $this->artisan('escalas:rotinas')->assertSuccessful();

    Queue::assertNotPushed(RodarRotinaDaOrganizacao::class);
});

it('agenda as rotinas das escalas a cada 15 minutos e as da programação às 5h', function (): void {
    foreach (['escalas:rotinas' => '*/15 * * * *', 'programacao:rotinas' => '0 5 * * *'] as $comando => $expressao) {
        $evento = agendado($comando);
        expect($evento->expression)->toBe($expressao)
            ->and($evento->onOneServer)->toBeTrue()
            ->and($evento->withoutOverlapping)->toBeTrue();
    }
});
