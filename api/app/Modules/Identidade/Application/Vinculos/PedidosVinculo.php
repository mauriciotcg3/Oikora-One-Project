<?php

namespace App\Modules\Identidade\Application\Vinculos;

/** Persistência dos pedidos de vínculo, sob a RLS da organização, menos `daConta` (via estreita). */
interface PedidosVinculo
{
    /** @return string|null uuid do pedido; null quando a conta já tem um pendente na organização */
    public function criar(int $organizacaoId, int $igrejaId, int $contaId, string $nome, string $nascimento, ?string $mensagem): ?string;

    /** @return list<array{id: string, igreja: array{id: string, nome: string}, estado: string, motivo: string|null, pedido_em: string, decidido_em: string|null}> */
    public function daConta(int $contaId): array;

    /**
     * Pendentes das igrejas, do mais antigo para o mais novo.
     *
     * @param  list<int>  $igrejaIds
     * @return array{itens: list<PedidoDeVinculo>, total: int}
     */
    public function pendentes(array $igrejaIds, int $pagina, int $porPagina): array;

    /** Lê e bloqueia o pedido até o fim da transação. */
    public function bloquear(string $uuid): ?PedidoDeVinculo;

    /**
     * @param  list<int>  $contaIds
     * @return array<int, ContatosDeQuemPediu> por conta
     */
    public function contatos(array $contaIds): array;

    /**
     * @param  list<int>  $pessoaIds
     * @return list<int> as que já têm acesso ativo
     */
    public function pessoasComConta(array $pessoaIds): array;

    /** Cria o acesso de membro, sem papel, e devolve o id. */
    public function criarAcesso(int $organizacaoId, int $contaId, int $pessoaId): int;

    public function aprovar(int $id, int $acessoId, int $porAcessoId): void;

    public function recusar(int $id, string $motivo, int $porAcessoId): void;
}
