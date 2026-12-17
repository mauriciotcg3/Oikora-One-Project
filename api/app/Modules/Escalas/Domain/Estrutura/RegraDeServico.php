<?php

namespace App\Modules\Escalas\Domain\Estrutura;

use InvalidArgumentException;

/**
 * Quando e quanto a Pessoa aceita servir, em todos os ministérios e igrejas (P2 FR-012; RN-09). Quebrar a
 * regra avisa quem monta a escala, nunca impede.
 */
final readonly class RegraDeServico
{
    /** @var list<int> 0 (domingo) a 6 (sábado), em ordem; vazia: qualquer dia */
    public array $diasDaSemana;

    /** @var list<Periodo> em ordem; vazia: qualquer período */
    public array $periodos;

    /**
     * @param  list<int>  $diasDaSemana
     * @param  list<Periodo>  $periodos
     * @param  int|null  $maximoNoMes  null: sem limite
     * @param  int|null  $parPessoaId  com quem prefere servir
     */
    public function __construct(
        array $diasDaSemana = [],
        array $periodos = [],
        public ?int $maximoNoMes = null,
        public bool $umPorDia = false,
        public ?int $parPessoaId = null,
    ) {
        if (array_diff($diasDaSemana, range(0, 6)) !== [] || ($maximoNoMes !== null && $maximoNoMes < 1)) {
            throw new InvalidArgumentException('escalas.regra_invalida');
        }

        $this->diasDaSemana = array_values(array_intersect(range(0, 6), $diasDaSemana));
        $this->periodos = array_values(array_filter(Periodo::cases(), static fn (Periodo $periodo): bool => in_array($periodo, $periodos, true)));
    }
}
