<?php

namespace App\Modules\Programacao\Infrastructure;

use App\Shared\Rotinas\Rotina as RotinaDeModulo;

/** Rotina do módulo, descoberta em `Infrastructure/Rotinas` ou `Infrastructure/<Assunto>/Rotinas` e rodada por `programacao:rotinas`. */
interface Rotina extends RotinaDeModulo {}
