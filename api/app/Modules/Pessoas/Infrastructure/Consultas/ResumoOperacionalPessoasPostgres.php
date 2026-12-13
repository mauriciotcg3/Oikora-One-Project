<?php

namespace App\Modules\Pessoas\Infrastructure\Consultas;

use App\Modules\Pessoas\Application\Consultas\ListarPessoas;
use App\Modules\Pessoas\Application\Consultas\ResumoOperacionalPessoas;
use App\Modules\Pessoas\Application\Mesclagem\Mesclagens;
use App\Modules\Pessoas\Application\Transferencias\Transferencias;
use App\Modules\Pessoas\Domain\Situacao;

final readonly class ResumoOperacionalPessoasPostgres implements ResumoOperacionalPessoas
{
    public function __construct(
        private ListarPessoas $pessoas,
        private Mesclagens $mesclagens,
        private Transferencias $transferencias,
    ) {}

    public function ativas(): int
    {
        return $this->pessoas->executar(['situacao' => Situacao::Ativa->value], 1, 1, 'nome')['total'];
    }

    public function fichasIncompletas(): int
    {
        return $this->pessoas->executar(['ficha_incompleta' => true], 1, 1, 'nome')['total'];
    }

    public function duplicidades(): int
    {
        return $this->mesclagens->pares(1, 1)['total'];
    }

    /**
     * @param  list<int>  $origens
     * @param  list<int>  $destinos
     */
    public function transferenciasPendentes(array $origens, array $destinos): int
    {
        return count(array_filter(
            $this->transferencias->visiveis($origens, $destinos),
            static fn (array $transferencia): bool => $transferencia['estado'] === 'solicitada',
        ));
    }
}
