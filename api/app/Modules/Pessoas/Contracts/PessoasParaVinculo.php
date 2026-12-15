<?php

namespace App\Modules\Pessoas\Contracts;

/**
 * Pessoas da igreja para a decisão de um pedido de vínculo (OIK-ADR-0003 §6), sob a RLS da organização em
 * contexto. Lida como rotina de sistema: quem decide vínculo não precisa ver a ficha, só reconhecer a Pessoa.
 */
interface PessoasParaVinculo
{
    /**
     * Pessoas da igreja, fora da lixeira, com nome parecido ou com o mesmo e-mail ou telefone.
     *
     * @return list<array{id: int, uuid: string, nome: string, motivos: list<string>}> até 5; `motivos`: `nome`, `email`, `celular`
     */
    public function sugerir(int $igrejaId, string $nome, ?string $email, ?string $celular): array;

    /** Id da Pessoa, se ela é desta igreja e não está na lixeira. */
    public function daIgreja(int $igrejaId, string $pessoaUuid): ?int;

    /** @return array{id: int, uuid: string} */
    public function criar(int $organizacaoId, int $igrejaId, string $nome, ?string $nascimento, ?string $email, ?string $celular, int $autorAcessoId): array;
}
