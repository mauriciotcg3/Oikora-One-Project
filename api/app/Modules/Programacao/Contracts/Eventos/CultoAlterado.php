<?php

namespace App\Modules\Programacao\Contracts\Eventos;

use App\Modules\Programacao\Contracts\Culto;

/**
 * A data, o início ou o fim do culto mudou. Sai depois do commit: quem ouve abre o próprio contexto da
 * organização e precisa aguentar receber o fato mais de uma vez.
 */
final readonly class CultoAlterado
{
    public function __construct(
        public int $organizacaoId,
        public Culto $antes,
        public Culto $culto,
    ) {}
}
