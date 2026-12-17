<?php

namespace App\Modules\Identidade\Application\Vinculos;

/** Pedido lido pela organização, com o que a pessoa informou. */
final readonly class PedidoDeVinculo
{
    public function __construct(
        public int $id,
        public string $uuid,
        public int $organizacaoId,
        public int $igrejaId,
        public int $contaId,
        public string $nome,
        public ?string $nascimento,
        public ?string $mensagem,
        public string $estado,
        public string $pedidoEm,
    ) {}

    public function pendente(): bool
    {
        return $this->estado === 'pendente';
    }
}
