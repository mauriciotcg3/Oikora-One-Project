<?php

namespace App\Modules\Escalas\Application\Estrutura\Membros;

use App\Modules\Escalas\Domain\Estrutura\RegraDeServico;

/** Persistência das regras de serviço, uma por Pessoa na organização, sob a RLS. */
interface RegrasDeServico
{
    /** Sem regra gravada, devolve a que não restringe nada. */
    public function daPessoa(int $pessoaId): RegraDeServico;

    public function gravar(int $organizacaoId, int $pessoaId, RegraDeServico $regra): void;
}
