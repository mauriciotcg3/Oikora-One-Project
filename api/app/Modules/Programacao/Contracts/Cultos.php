<?php

namespace App\Modules\Programacao\Contracts;

/** Leitura da agenda de cultos para os outros módulos (OIK-ADR-0018 §1), sob a RLS da organização em contexto. */
interface Cultos
{
    /** Também o cancelado: quem chama confere `cancelado`. */
    public function porId(int $id): ?Culto;

    /** Também o cancelado: quem chama confere `cancelado`. */
    public function porUuid(string $uuid): ?Culto;

    /**
     * Cultos não cancelados do mês `AAAA-MM`, em ordem de data e início.
     *
     * @param  list<int>  $igrejaIds
     * @return list<Culto>
     */
    public function doMes(array $igrejaIds, string $mes): array;

    /**
     * Cultos não cancelados do dia `AAAA-MM-DD` em todas as igrejas da organização, em ordem de início.
     *
     * @return list<Culto>
     */
    public function doDia(string $data): array;
}
