<?php

namespace App\Shared\Rotinas;

use Carbon\CarbonImmutable;

/**
 * Rotina agendada de um módulo, executada uma vez por organização disponível, com o contexto da RLS dela e
 * numa transação própria. `$agora` está no fuso da organização (RN-23 da OIK-SPEC-0006); a rotina decide se
 * é hora e é idempotente, porque roda de novo no próximo ciclo.
 */
interface Rotina
{
    public function executar(int $organizacaoId, CarbonImmutable $agora): void;
}
