<?php

namespace App\Modules\Identidade\Contracts;

/**
 * Quem está na área do membro e quem pode estar (OIK-ADR-0019 §2; OIK-ADR-0017 §2, §5), sob a RLS da
 * organização em contexto. É lido a cada chamada, sem cache: acesso revogado deixa de valer no pedido
 * seguinte (OIK-ADR-0003 §11).
 */
interface AcessoDeMembro
{
    /** Null sem conta autenticada ou sem acesso ativo: quem chama nega. */
    public function daSessao(): ?MembroDaSessao;

    /** A Pessoa tem acesso ativo na organização em contexto (exigido para ocupar cargo, RN-04). */
    public function pessoaTemAcessoAtivo(int $pessoaId): bool;
}
