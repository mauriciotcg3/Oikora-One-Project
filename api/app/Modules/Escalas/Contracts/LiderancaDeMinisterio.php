<?php

namespace App\Modules\Escalas\Contracts;

/**
 * O que a Pessoa da sessão pode nos ministérios da organização em contexto (OIK-ADR-0017 §2). Vale só para o
 * pedido em andamento: trocar o ocupante ou revogar o acesso tira a liderança no pedido seguinte. Sem conta,
 * sem acesso ativo ou em ministério desativado, a resposta é sempre não.
 */
interface LiderancaDeMinisterio
{
    /** Ocupa cargo com liderança no ministério ou no pai dele (RN-03). */
    public function lidera(int $ministerioId): bool;

    /** Lidera ou recebeu a delegação "criar escala" e continua membro do ministério ou do pai (RN-05). */
    public function podeMontar(int $ministerioId): bool;

    /** @return array<int, string> id → uuid */
    public function ministeriosLiderados(): array;

    /** @return array<int, string> id → uuid */
    public function ministeriosQuePodeMontar(): array;
}
