<?php

namespace App\Modules\Programacao\Domain\ProgramacaoFixa;

/** O que a geração faz com cada data da programação fixa. Só `novo` vira culto (RN-16, RN-17). */
enum SituacaoDaPrevia: string
{
    case Novo = 'novo';
    case Existente = 'existente';
    /** A secretaria cancelou o culto desta data: gerar de novo não o recria. */
    case Cancelado = 'cancelado';
    case DiaBloqueado = 'dia_bloqueado';
}
