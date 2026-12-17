<?php

namespace App\Modules\Programacao\Application\ProgramacaoFixa;

/** Culto que se repete na igreja e de onde saem os cultos de cada mês (RN-17). */
final readonly class ProgramacaoFixa
{
    public function __construct(
        public int $id,
        public string $uuid,
        public int $igrejaId,
        public DadosDaProgramacao $dados,
    ) {}
}
