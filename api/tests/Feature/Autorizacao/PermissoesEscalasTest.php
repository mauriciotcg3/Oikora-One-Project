<?php

use App\Modules\Auditoria\Domain\EventoAuditoria;
use App\Modules\Autorizacao\Application\CriarPapeisProntos;
use App\Modules\Autorizacao\Domain\Permissao;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/** Catálogos das escalas (OIK-SPEC-0006 T-02; OIK-ADR-0017 §4, §6). */
const PERMISSOES_ESCALAS = [
    'vinculos.decidir',
    'ministerios.gerir',
    'ministerios.membros.gerir',
    'programacao.gerir',
    'programacao.bloqueios.todas',
    'escalas.gerir',
    'escalas.relatorios.ver',
    'escalas.clima.ver',
];

/** @param  list<Permissao>  $permissoes @return list<string> */
function valoresDe(array $permissoes): array
{
    return array_map(fn (Permissao $p): string => $p->value, $permissoes);
}

/** @return list<string> permissões antigas, de antes das escalas */
function permissoesAntigas(array $permissoes): array
{
    return array_values(array_diff(valoresDe($permissoes), PERMISSOES_ESCALAS));
}

function migrationDasEscalas(): Migration
{
    return require app_path('Modules/Autorizacao/Infrastructure/Database/Migrations/2026_12_08_000100_permissoes_escalas_nos_papeis_prontos.php');
}

/** Roda a migration como o deploy: pelo `oikora_dono`. */
function migrarComoDono(string $sentido): void
{
    DB::usingConnection('pgsql_dono', fn () => migrationDasEscalas()->{$sentido}());
}

/** @return list<string> */
function permissoesGravadas(int $papelId): array
{
    return DB::connection('pgsql_dono')->table('papel_permissoes')->where('papel_id', $papelId)->orderBy('permissao')->pluck('permissao')->all();
}

it('tem as oito permissões das escalas, com rótulo e grupo', function (): void {
    expect(valoresDe(Permissao::cases()))->toContain(...PERMISSOES_ESCALAS);

    foreach (PERMISSOES_ESCALAS as $valor) {
        $permissao = Permissao::from($valor);
        expect($permissao->rotulo())->not->toBe('')
            ->and($permissao->grupo())->toBe('Escalas')
            ->and($permissao->categoriaSensivel())->toBeNull();
    }
});

it('dá todas ao Administrador e todas menos o bloqueio geral à Secretaria', function (): void {
    $administrador = array_intersect(valoresDe(CriarPapeisProntos::doAdministrador()), PERMISSOES_ESCALAS);
    $secretaria = array_intersect(valoresDe(CriarPapeisProntos::daSecretaria()), PERMISSOES_ESCALAS);

    expect(array_values($administrador))->toEqualCanonicalizing(PERMISSOES_ESCALAS)
        ->and(array_values($secretaria))->toEqualCanonicalizing(array_values(array_diff(PERMISSOES_ESCALAS, ['programacao.bloqueios.todas'])));
});

it('só deixa pedir por concessão temporária o acesso aos relatórios', function (): void {
    $solicitaveis = array_filter(PERMISSOES_ESCALAS, fn (string $valor): bool => Permissao::from($valor)->solicitavel());

    expect(array_values($solicitaveis))->toBe(['escalas.relatorios.ver']);
});

it('grava no banco só a concessão temporária que o catálogo permite', function (): void {
    $org = criarOrganizacao();
    $igreja = criarIgreja($org);
    $acesso = criarAcesso($org, criarConta(), criarPessoa($org, $igreja));
    $pedido = inserirComoDono('solicitacoes_permissao', [
        'organizacao_id' => $org, 'solicitante_acesso_id' => $acesso, 'justificativa' => 'x', 'duracao_horas' => 1,
    ]);
    $gravar = fn (string $permissao) => DB::connection('pgsql_dono')->table('solicitacao_permissoes')->insert([
        'organizacao_id' => $org, 'solicitacao_id' => $pedido, 'permissao' => $permissao, 'escopo_tipo' => 'igreja', 'escopo_id' => $igreja,
    ]);

    $gravar('escalas.relatorios.ver');
    expect(fn () => $gravar('escalas.gerir'))->toThrow(QueryException::class, 'solicitacao_permissoes_solicitavel');
});

it('leva as permissões aos papéis prontos das organizações que já existem, sem duplicar', function (): void {
    $org = criarOrganizacao();
    $administrador = criarPapel($org, 'Administrador', permissoesAntigas(CriarPapeisProntos::doAdministrador()), 'administrador');
    $secretaria = criarPapel($org, 'Secretaria', permissoesAntigas(CriarPapeisProntos::daSecretaria()), 'secretaria');
    $criado = criarPapel($org, 'Recepção', [Permissao::PessoasVer]);

    migrarComoDono('up');
    migrarComoDono('up');

    expect(permissoesGravadas($administrador))->toEqualCanonicalizing(valoresDe(CriarPapeisProntos::doAdministrador()))
        ->and(permissoesGravadas($secretaria))->toEqualCanonicalizing(valoresDe(CriarPapeisProntos::daSecretaria()))
        ->and(permissoesGravadas($criado))->toBe(['pessoas.ver']);
});

it('desfaz a migration tirando as permissões e o catálogo delas, e volta a aplicar', function (): void {
    $org = criarOrganizacao();
    $papel = criarPapel($org, 'Administrador', CriarPapeisProntos::doAdministrador(), 'administrador');

    migrarComoDono('down');
    try {
        expect(permissoesGravadas($papel))->toEqualCanonicalizing(permissoesAntigas(CriarPapeisProntos::doAdministrador()))
            ->and(fn () => criarPapel($org, 'Outro', ['escalas.gerir']))->toThrow(QueryException::class, 'papel_permissoes_catalogo');
    } finally {
        migrarComoDono('up');
    }

    expect(permissoesGravadas($papel))->toEqualCanonicalizing(valoresDe(CriarPapeisProntos::doAdministrador()));
});

it('tem os eventos de auditoria das escalas', function (): void {
    $eventos = array_map(fn (EventoAuditoria $e): string => $e->value, EventoAuditoria::cases());

    expect($eventos)->toContain(
        'ministerio.criado', 'ministerio.alterado', 'ministerio.desativado', 'ministerio.excluido',
        'ministerio.cargo_ocupado', 'ministerio.cargo_desocupado', 'ministerio.delegacao_concedida', 'ministerio.delegacao_retirada',
        'escala.publicada', 'escala.alterada', 'escala.cancelada', 'escala.voltou_rascunho',
        'culto.cancelado', 'programacao.dia_bloqueado', 'programacao.dia_desbloqueado',
        'membro.vinculo_aprovado', 'membro.vinculo_recusado',
    );
});

it('não aceita nome, contato nem texto livre nos metadados desses eventos', function (): void {
    $novos = array_filter(EventoAuditoria::cases(), fn (EventoAuditoria $e): bool => preg_match('/^(ministerio|escala|culto|programacao|membro)\./', $e->value) === 1);
    expect($novos)->toHaveCount(17);

    foreach ($novos as $evento) {
        expect($evento->metadadosPermitidos())->not->toBeEmpty();
        foreach ($evento->metadadosPermitidos() as $chave) {
            expect($chave)->not->toMatch('/nome|email|celular|telefone|motivo$|observacao|mensagem/');
        }
    }
});
