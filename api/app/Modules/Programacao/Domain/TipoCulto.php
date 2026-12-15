<?php

namespace App\Modules\Programacao\Domain;

enum TipoCulto: string
{
    case Culto = 'culto';
    case Reuniao = 'reuniao';
    case Evento = 'evento';
    case Especial = 'especial';
}
