<?php

namespace App\Modules\Avisos\Application;

final readonly class ResumoOperacionalAvisos
{
    public function __construct(private CaixaDeAvisos $caixa) {}

    /** @return array{nao_lidos: int, acionaveis: int} */
    public function daConta(int $contaId): array
    {
        return [
            'nao_lidos' => $this->caixa->naoLidos($contaId),
            'acionaveis' => $this->caixa->acionaveisNaoLidos($contaId),
        ];
    }
}
