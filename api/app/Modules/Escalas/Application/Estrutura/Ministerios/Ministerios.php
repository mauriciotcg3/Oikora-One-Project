<?php

namespace App\Modules\Escalas\Application\Estrutura\Ministerios;

/** Persistência dos ministérios, sob a RLS da organização em contexto. */
interface Ministerios
{
    /**
     * Uma mudança de estrutura por vez na organização, até o fim da transação: nome, hierarquia e ocupante
     * são conferidos antes de gravar.
     */
    public function travarEstrutura(int $organizacaoId): void;

    /**
     * @param  list<int>  $igrejaIds
     * @return list<Ministerio> ativos e inativos, por nome
     */
    public function dasIgrejas(array $igrejaIds): array;

    public function porUuid(string $uuid): ?Ministerio;

    public function porId(int $id): ?Ministerio;

    /** @return list<Ministerio> por nome */
    public function subministerios(int $paiId): array;

    /** Sem diferenciar maiúsculas; ministério inativo também ocupa o nome (RN-02). */
    public function nomeEmUso(int $igrejaId, string $nome, ?int $excetoId): bool;

    public function criar(int $organizacaoId, int $igrejaId, ?int $paiId, DadosDoMinisterio $dados): Ministerio;

    public function alterar(Ministerio $ministerio, ?int $paiId, bool $ativo, DadosDoMinisterio $dados): Ministerio;

    /** Apaga com os cargos, ocupações e membros; sub-ministério que restar (inativo) fica sem pai. */
    public function excluir(int $id): void;
}
