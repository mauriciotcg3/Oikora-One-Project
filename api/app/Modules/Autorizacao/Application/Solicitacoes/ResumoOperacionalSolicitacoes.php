<?php

namespace App\Modules\Autorizacao\Application\Solicitacoes;

use App\Modules\Autorizacao\Application\AntiEscalada;
use App\Modules\Autorizacao\Domain\ItemSolicitado;

final readonly class ResumoOperacionalSolicitacoes
{
    public function __construct(
        private SolicitacoesDePermissao $solicitacoes,
        private AntiEscalada $antiEscalada,
    ) {}

    public function decidiveisPor(int $acessoId): int
    {
        $total = 0;
        foreach ($this->solicitacoes->listar($acessoId, 'aprovaveis') as $solicitacao) {
            $itens = $solicitacao['itens'] ?? [];
            if ($itens !== [] && $this->podeDecidirTodos($itens)) {
                $total++;
            }
        }

        return $total;
    }

    /** @param list<ItemSolicitado> $itens */
    private function podeDecidirTodos(array $itens): bool
    {
        foreach ($itens as $item) {
            if ($this->antiEscalada->semCobertura([$item->permissao->value], $item->escopoTipo, $item->escopoId) !== []) {
                return false;
            }
        }

        return true;
    }
}
