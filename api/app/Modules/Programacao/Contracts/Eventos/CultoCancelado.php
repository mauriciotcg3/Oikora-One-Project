<?php

namespace App\Modules\Programacao\Contracts\Eventos;

use App\Modules\Programacao\Contracts\Culto;

/**
 * O culto foi cancelado, por decisão direta ou por dia sem culto (RN-16). Sai depois do commit: quem ouve
 * abre o próprio contexto da organização e precisa aguentar receber o fato mais de uma vez.
 */
final readonly class CultoCancelado
{
    public function __construct(
        public int $organizacaoId,
        public Culto $culto,
    ) {}
}
