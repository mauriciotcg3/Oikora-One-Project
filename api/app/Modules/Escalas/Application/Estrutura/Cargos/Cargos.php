<?php

namespace App\Modules\Escalas\Application\Estrutura\Cargos;

/** Persistência dos cargos, das ocupações e da participação que ocupar um cargo cria, sob a RLS. */
interface Cargos
{
    /** @return list<Cargo> na ordem de criação */
    public function doMinisterio(int $ministerioId): array;

    public function porUuid(string $uuid): ?Cargo;

    public function criar(int $organizacaoId, int $ministerioId, string $nome, bool $lideranca): Cargo;

    public function alterar(int $id, string $nome, bool $lideranca): void;

    public function excluir(int $id): void;

    /** Abre a ocupação vigente e devolve o uuid dela. */
    public function ocupar(int $organizacaoId, int $cargoId, int $pessoaId): string;

    /** Encerra a ocupação vigente e devolve o uuid dela, ou null se o cargo estava vago. */
    public function desocupar(int $cargoId): ?string;

    /** Sem efeito para quem já é membro. */
    public function tornarMembro(int $organizacaoId, int $ministerioId, int $pessoaId): void;
}
