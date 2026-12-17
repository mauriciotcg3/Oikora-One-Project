<?php

namespace App\Modules\Escalas\Application\Estrutura\Funcoes;

final readonly class DadosDaFuncao
{
    /**
     * @param  int  $quantidadePadrao  pessoas por culto
     * @param  string|null  $roteiro  passo a passo de quem serve
     * @param  int|null  $chegadaEmMinutos  quanto antes do culto chegar
     */
    public function __construct(
        public string $nome,
        public ?string $descricao,
        public int $quantidadePadrao,
        public ?string $icone,
        public ?string $roteiro,
        public ?int $chegadaEmMinutos,
        public bool $ativa,
    ) {}
}
