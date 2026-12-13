<?php

use App\Modules\Autorizacao\Domain\Permissao;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Permissões das escalas (OIK-ADR-0017 §4; OIK-SPEC-0006 T-02): entram no catálogo do banco e nos papéis
 * prontos das organizações que já existem. Repetir não duplica.
 */
return new class extends Migration
{
    /** Também as da Secretaria, menos `SO_DO_ADMINISTRADOR`. */
    private const NOVAS = [
        'vinculos.decidir', 'ministerios.gerir', 'ministerios.membros.gerir', 'programacao.gerir',
        'programacao.bloqueios.todas', 'escalas.gerir', 'escalas.relatorios.ver', 'escalas.clima.ver',
    ];

    private const SO_DO_ADMINISTRADOR = ['programacao.bloqueios.todas'];

    public function up(): void
    {
        $this->gravarCatalogo(Permissao::cases());

        $this->darAoPapel('administrador', self::NOVAS);
        $this->darAoPapel('secretaria', array_values(array_diff(self::NOVAS, self::SO_DO_ADMINISTRADOR)));
    }

    public function down(): void
    {
        foreach (['papel_permissoes', 'solicitacao_permissoes', 'concessao_permissoes'] as $tabela) {
            DB::table($tabela)->whereIn('permissao', self::NOVAS)->delete();
        }

        $this->gravarCatalogo(array_filter(
            Permissao::cases(),
            static fn (Permissao $permissao): bool => ! in_array($permissao->value, self::NOVAS, true),
        ));
    }

    /** @param  list<string>  $permissoes */
    private function darAoPapel(string $sistema, array $permissoes): void
    {
        foreach ($permissoes as $permissao) {
            DB::insert(
                'insert into papel_permissoes (organizacao_id, papel_id, permissao)
                 select organizacao_id, id, ? from papeis where sistema = ?
                 on conflict (organizacao_id, papel_id, permissao) do nothing',
                [$permissao, $sistema],
            );
        }
    }

    /** @param  list<Permissao>  $permissoes */
    private function gravarCatalogo(array $permissoes): void
    {
        $solicitaveis = array_values(array_filter($permissoes, static fn (Permissao $permissao): bool => $permissao->solicitavel()));

        $this->trocarCheck('papel_permissoes', 'papel_permissoes_catalogo', $permissoes);
        $this->trocarCheck('solicitacao_permissoes', 'solicitacao_permissoes_solicitavel', $solicitaveis);
        $this->trocarCheck('concessao_permissoes', 'concessao_permissoes_solicitavel', $solicitaveis);
    }

    /** @param  list<Permissao>  $permissoes */
    private function trocarCheck(string $tabela, string $nome, array $permissoes): void
    {
        $lista = implode(', ', array_map(static fn (Permissao $permissao): string => "'{$permissao->value}'", $permissoes));

        DB::statement("alter table {$tabela} drop constraint if exists {$nome}");
        DB::statement("alter table {$tabela} add constraint {$nome} check (permissao in ({$lista}))");
    }
};
