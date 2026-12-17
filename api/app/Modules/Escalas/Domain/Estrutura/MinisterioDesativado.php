<?php

namespace App\Modules\Escalas\Domain\Estrutura;

/**
 * O ministério foi desativado (RN-26). Fato interno das Escalas, publicado depois do commit: quem ouve abre o
 * próprio contexto da organização e precisa aguentar receber o fato mais de uma vez.
 */
final readonly class MinisterioDesativado
{
    public function __construct(
        public int $organizacaoId,
        public int $ministerioId,
    ) {}
}
