<?php

namespace App\Modules\Identidade\Contracts;

/** Quem age na área do membro: a Pessoa ligada ao acesso ativo da conta na organização em contexto. */
final readonly class MembroDaSessao
{
    public function __construct(
        public int $organizacaoId,
        public int $contaId,
        public int $acessoId,
        public int $pessoaId,
    ) {}
}
