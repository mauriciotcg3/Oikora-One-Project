<?php

namespace App\Modules\Programacao\Infrastructure\Rotinas;

use App\Modules\Programacao\Application\ProgramacaoFixa\GeracaoDeCultos;
use App\Modules\Programacao\Application\ProgramacaoFixa\ProgramacoesFixas;
use App\Modules\Programacao\Infrastructure\Rotina;
use Carbon\CarbonImmutable;

/**
 * Cria os cultos do mês seguinte a partir do dia de geração de cada programação (RN-17), uma vez por mês:
 * se o agendador falhou no dia, o próximo ciclo recupera.
 */
final readonly class GerarCultosDoMes implements Rotina
{
    public function __construct(
        private ProgramacoesFixas $programacoes,
        private GeracaoDeCultos $geracao,
    ) {}

    public function executar(int $organizacaoId, CarbonImmutable $agora): void
    {
        $mes = $agora->startOfMonth()->addMonth()->format('Y-m');
        $programacoes = $this->programacoes->aGerar($mes, $agora->day);

        if ($programacoes !== []) {
            $this->geracao->gerar($organizacaoId, $programacoes, $mes, $agora->toDateString());
        }
    }
}
