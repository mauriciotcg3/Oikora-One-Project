<?php

namespace App\Modules\Identidade\Infrastructure;

use App\Modules\Identidade\Contracts\AcessoDeMembro;
use App\Modules\Identidade\Contracts\AcessosDaOrganizacao;
use App\Modules\Identidade\Contracts\MembroDaSessao;
use Illuminate\Contracts\Auth\Factory;
use Illuminate\Support\Facades\DB;

/** Consulta sob a RLS: só enxerga os acessos da organização em contexto. */
final readonly class AcessoDeMembroPostgres implements AcessoDeMembro
{
    public function __construct(
        private Factory $autenticacao,
        private AcessosDaOrganizacao $acessos,
    ) {}

    public function daSessao(): ?MembroDaSessao
    {
        $contaId = $this->autenticacao->guard()->id();
        if ($contaId === null) {
            return null;
        }

        $acesso = DB::table('acessos')
            ->where('conta_id', (int) $contaId)
            ->where('estado', 'ativo')
            ->first(['id', 'organizacao_id', 'pessoa_id']);

        return $acesso === null ? null : new MembroDaSessao(
            organizacaoId: (int) $acesso->organizacao_id,
            contaId: (int) $contaId,
            acessoId: (int) $acesso->id,
            pessoaId: (int) $acesso->pessoa_id,
        );
    }

    public function pessoaTemAcessoAtivo(int $pessoaId): bool
    {
        return $this->acessos->ativoDaPessoa($pessoaId) !== null;
    }
}
