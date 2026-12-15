<?php

namespace App\Modules\Organizacao\Contracts;

/**
 * O que se sabe de uma igreja sem acesso nenhum (OIK-ADR-0003 §6): o mínimo para a pessoa achar a dela e
 * pedir vínculo. Só igrejas de organizações disponíveis, de todas elas.
 */
interface IgrejasPublicas
{
    /**
     * Busca por parte do nome, sem diferenciar maiúsculas e acentos.
     *
     * `cidade` ainda não existe no cadastro de igrejas: vem null até o cadastro guardá-la.
     *
     * @return list<array{id: string, nome: string, cidade: string|null}> `id` é o identificador público
     */
    public function buscar(string $termo): array;

    /** @return array{id: int, organizacao_id: int, nome: string}|null ids internos, nunca para resposta */
    public function localizar(string $uuid): ?array;
}
