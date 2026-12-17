<?php

namespace App\Modules\Programacao\Application\ProgramacaoFixa;

/** Persistência da programação fixa e do que ela já gerou, sob a RLS da organização em contexto. */
interface ProgramacoesFixas
{
    /**
     * @param  list<int>  $igrejaIds
     * @return list<ProgramacaoFixa> ativas e inativas, por dia da semana e início
     */
    public function dasIgrejas(array $igrejaIds): array;

    /** Bloqueada até o fim da transação. */
    public function bloquear(string $uuid): ?ProgramacaoFixa;

    public function criar(int $organizacaoId, int $igrejaId, DadosDaProgramacao $dados): ProgramacaoFixa;

    public function alterar(ProgramacaoFixa $programacao, DadosDaProgramacao $dados): ProgramacaoFixa;

    /**
     * Ativas cujo dia de geração já chegou e que ainda não geraram o mês.
     *
     * @param  string  $mes  `AAAA-MM`
     * @return list<ProgramacaoFixa>
     */
    public function aGerar(string $mes, int $diaDeHoje): array;

    /**
     * Cultos das igrejas no mês, também os cancelados, para não repetir.
     *
     * @param  list<int>  $igrejaIds
     * @return list<array{igreja_id: int, titulo: string, data: string, inicio: string, cancelado: bool}>
     */
    public function cultosDoMes(array $igrejaIds, string $mes): array;

    /** @param  list<CultoPrevisto>  $previstos */
    public function criarCultos(int $organizacaoId, array $previstos): void;

    /**
     * Anota que as programações já geraram o mês. Repetir não muda nada.
     *
     * @param  list<ProgramacaoFixa>  $programacoes
     */
    public function marcarGeradas(int $organizacaoId, array $programacoes, string $mes): void;
}
