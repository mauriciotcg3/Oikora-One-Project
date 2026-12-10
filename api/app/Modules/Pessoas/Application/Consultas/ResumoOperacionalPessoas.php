<?php

namespace App\Modules\Pessoas\Application\Consultas;

interface ResumoOperacionalPessoas
{
    public function ativas(): int;

    public function fichasIncompletas(): int;

    public function duplicidades(): int;

    /**
     * @param  list<int>  $origens
     * @param  list<int>  $destinos
     */
    public function transferenciasPendentes(array $origens, array $destinos): int;
}
