<?php

namespace App\Modules\Escalas\Domain\Estrutura;

enum NivelDaHabilidade: string
{
    case Apta = 'apta';
    /** Ainda aprende a função: só entra como extra, junto de alguém apto (RN-11). */
    case Aprendiz = 'aprendiz';
}
