<?php

namespace App\Modules\Escalas\Application\Estrutura\Delegacoes;

/** Persistência das delegações, sob a RLS. Só as vigentes aparecem; a retirada fica no histórico. */
interface Delegacoes
{
    /** @return list<Delegacao> na ordem em que foram concedidas */
    public function doMinisterio(int $ministerioId): array;

    /**
     * Delegações que a Pessoa tem no ministério ou nos sub-ministérios dele.
     *
     * @return list<Delegacao>
     */
    public function daPessoa(int $pessoaId, int $ministerioId): array;

    /** A Pessoa é membro vigente do ministério ou do pai dele, o que a delegação exige. */
    public function podeReceber(int $ministerioId, int $pessoaId): bool;

    public function conceder(int $organizacaoId, int $ministerioId, int $pessoaId, int $concedidaPorId): Delegacao;

    public function retirar(int $id): void;
}
