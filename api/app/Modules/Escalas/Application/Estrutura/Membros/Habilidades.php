<?php

namespace App\Modules\Escalas\Application\Estrutura\Membros;

use App\Modules\Escalas\Domain\Estrutura\NivelDaHabilidade;

/** Persistência do que cada membro sabe fazer no ministério, sob a RLS. */
interface Habilidades
{
    /**
     * Em lote, na ordem das funções do ministério.
     *
     * @param  list<int>  $membroIds
     * @return array<int, list<array{funcao: string, nivel: NivelDaHabilidade}>> membro → uuid da função e nível
     */
    public function de(array $membroIds): array;

    /**
     * Troca todas as habilidades do membro. A que continua com o mesmo nível não perde o histórico.
     *
     * @param  array<int, NivelDaHabilidade>  $niveis  função → nível
     */
    public function definir(int $organizacaoId, int $membroId, array $niveis): void;
}
