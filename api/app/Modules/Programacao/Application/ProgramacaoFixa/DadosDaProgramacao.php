<?php

namespace App\Modules\Programacao\Application\ProgramacaoFixa;

use App\Modules\Programacao\Domain\ProgramacaoFixa\Recorrencia;
use App\Modules\Programacao\Domain\TipoCulto;

final readonly class DadosDaProgramacao
{
    /** Todo mês tem até o dia 28: depois dele, a geração automática pularia fevereiro. */
    public const ULTIMO_DIA_DE_GERACAO = 28;

    /**
     * @param  int  $diaDaSemana  0 (domingo) a 6 (sábado)
     * @param  int  $diaDeGeracao  dia do mês em que os cultos do mês seguinte são criados
     */
    public function __construct(
        public string $titulo,
        public TipoCulto $tipo,
        public int $diaDaSemana,
        public string $inicio,
        public ?string $fim,
        public Recorrencia $recorrencia,
        public int $diaDeGeracao,
        public bool $ativa,
    ) {}
}
