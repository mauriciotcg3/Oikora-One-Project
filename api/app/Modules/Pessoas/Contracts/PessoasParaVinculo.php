<?php

namespace App\Modules\Pessoas\Contracts;

/**
 * Pessoas da igreja para a decisão de um pedido de vínculo (OIK-ADR-0003 §6), sob a RLS da organização em
 * contexto. Lida como rotina de sistema: quem decide vínculo não precisa ver a ficha, só reconhecer a Pessoa.
 */
interface PessoasParaVinculo
{
    /**
     * Para cada pedido, as Pessoas da igreja dele, fora da lixeira, com nome parecido ou com o mesmo e-mail ou
     * telefone. Uma consulta só, qualquer que seja a quantidade de pedidos (PERF-002).
     *
     * @param  array<int, array{igreja_id: int, nome: string, email: string|null, celular: string|null}>  $pedidos  pelo id do pedido
     * @return array<int, list<array{id: int, uuid: string, nome: string, motivos: list<string>}>> pelo mesmo id, até 5 em cada; `motivos`: `nome`, `email`, `celular`
     */
    public function sugerir(array $pedidos): array;

    /** Id da Pessoa, se ela é desta igreja e não está na lixeira. */
    public function daIgreja(int $igrejaId, string $pessoaUuid): ?int;

    /** @return array{id: int, uuid: string} */
    public function criar(int $organizacaoId, int $igrejaId, string $nome, ?string $nascimento, ?string $email, ?string $celular, int $autorAcessoId): array;
}
