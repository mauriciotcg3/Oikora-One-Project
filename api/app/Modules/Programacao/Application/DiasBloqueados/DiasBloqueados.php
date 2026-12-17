<?php

namespace App\Modules\Programacao\Application\DiasBloqueados;

/** Persistência dos dias sem culto, sob a RLS. Bloqueio geral (sem igreja) conta para qualquer igreja. */
interface DiasBloqueados
{
    /**
     * Uma mudança de agenda por vez na organização, até o fim da transação: sem isso, um culto criado ao
     * mesmo tempo que o bloqueio ficaria num dia bloqueado.
     */
    public function travarAgenda(int $organizacaoId): void;

    public function bloqueado(int $igrejaId, string $data): bool;

    public function criar(int $organizacaoId, ?int $igrejaId, string $inicio, string $fim, string $motivo): Bloqueio;

    public function porUuid(string $uuid): ?Bloqueio;

    public function excluir(int $id): void;

    /**
     * Bloqueios que tocam o período, das igrejas e os gerais, em ordem de início.
     *
     * @param  list<int>  $igrejaIds
     * @param  string|null  $ate  null: sem fim
     * @return list<Bloqueio>
     */
    public function noPeriodo(array $igrejaIds, string $de, ?string $ate): array;
}
