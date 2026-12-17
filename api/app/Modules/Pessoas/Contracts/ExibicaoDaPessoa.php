<?php

namespace App\Modules\Pessoas\Contracts;

/**
 * O mínimo da ficha para mostrar a Pessoa a colegas em outros módulos, sob a RLS da organização em contexto.
 * Lido na hora, nunca copiado (OIK-SPEC-0006, RN-01). Quem chama já conferiu que pode mostrar.
 */
interface ExibicaoDaPessoa
{
    /** Pessoa da organização, fora da lixeira, ou null. */
    public function porUuid(string $pessoaUuid): ?PessoaExibida;

    /**
     * Em lote. Pessoa na lixeira fica de fora.
     *
     * @param  list<int>  $pessoaIds
     * @return array<int, PessoaExibida> id da Pessoa → exibição
     */
    public function de(array $pessoaIds): array;
}
