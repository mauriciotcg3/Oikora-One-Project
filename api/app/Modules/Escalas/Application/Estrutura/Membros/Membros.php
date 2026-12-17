<?php

namespace App\Modules\Escalas\Application\Estrutura\Membros;

/** Persistência da participação nos ministérios, sob a RLS. Só a vigente aparece; a encerrada fica no histórico. */
interface Membros
{
    /** @return list<Membro> */
    public function doMinisterio(int $ministerioId): array;

    public function porUuid(int $ministerioId, string $uuid): ?Membro;

    /** Inclui a Pessoa, ou devolve null se ela já é membro. */
    public function incluir(int $organizacaoId, int $ministerioId, int $pessoaId): ?Membro;

    public function encerrar(int $id): void;

    public function ocupaCargo(Membro $membro): bool;
}
