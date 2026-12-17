<?php

namespace App\Modules\Escalas\Application\Estrutura\Funcoes;

/** Persistência das funções dos ministérios, sob a RLS. */
interface Funcoes
{
    /** @return list<Funcao> ativas e inativas, na ordem do ministério */
    public function doMinisterio(int $ministerioId): array;

    /** Entra no fim da ordem. */
    public function criar(int $organizacaoId, int $ministerioId, DadosDaFuncao $dados): Funcao;

    public function alterar(Funcao $funcao, DadosDaFuncao $dados): Funcao;

    /** @param  list<int>  $funcaoIds  todas as do ministério, na ordem nova */
    public function ordenar(array $funcaoIds): void;
}
