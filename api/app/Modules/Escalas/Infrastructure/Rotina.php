<?php

namespace App\Modules\Escalas\Infrastructure;

use App\Shared\Rotinas\Rotina as RotinaDeModulo;

/** Rotina do módulo, descoberta em `Infrastructure/Rotinas` ou `Infrastructure/<Assunto>/Rotinas` e rodada por `escalas:rotinas`. */
interface Rotina extends RotinaDeModulo {}
