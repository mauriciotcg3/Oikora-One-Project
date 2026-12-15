<?php

namespace App\Modules\Programacao\Application\Cultos;

use App\Modules\Programacao\Contracts\Culto;

/** Escrita dos cultos, sob a RLS. A leitura para fora fica no Contract `Cultos`. */
interface CadastroDeCultos
{
    public function criar(int $organizacaoId, int $igrejaId, DadosDoCulto $dados): Culto;

    /** Culto não cancelado, bloqueado até o fim da transação. */
    public function bloquear(string $uuid): ?Culto;

    public function alterar(Culto $culto, DadosDoCulto $dados): Culto;

    public function cancelar(int $id): void;

    /**
     * Não cancelados do período, bloqueados até o fim da transação.
     *
     * @param  int|null  $igrejaId  null: todas as igrejas
     * @return list<Culto>
     */
    public function noPeriodo(?int $igrejaId, string $inicio, string $fim): array;
}
