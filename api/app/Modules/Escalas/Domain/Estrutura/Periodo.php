<?php

namespace App\Modules\Escalas\Domain\Estrutura;

enum Periodo: string
{
    case Manha = 'manha';
    case Tarde = 'tarde';
    case Noite = 'noite';
}
