<?php

namespace App\Modules\Escalas\Application\Estrutura\Membros;

use App\Modules\Escalas\Application\Resultado;
use App\Modules\Escalas\Domain\Estrutura\Periodo;
use App\Modules\Escalas\Domain\Estrutura\RegraDeServico;
use App\Modules\Pessoas\Contracts\ExibicaoDaPessoa;
use Illuminate\Support\Facades\Log;

/** Grava a regra inteira da Pessoa, que vale em todos os ministérios e igrejas dela. */
final readonly class DefinirRegraDeServico
{
    public function __construct(
        private ExibicaoDaPessoa $pessoas,
        private RegrasDeServico $regras,
    ) {}

    /**
     * @param  list<int>  $diasDaSemana
     * @param  list<Periodo>  $periodos
     */
    public function executar(
        int $organizacaoId,
        Membro $membro,
        array $diasDaSemana,
        array $periodos,
        ?int $maximoNoMes,
        bool $umPorDia,
        ?string $parUuid,
    ): Resultado {
        $par = $parUuid === null ? null : $this->pessoas->porUuid($parUuid);
        if ($parUuid !== null && $par === null) {
            return Resultado::invalido(['par' => 'pessoa_inexistente']);
        }
        if ($par?->id === $membro->pessoaId) {
            return Resultado::invalido(['par' => 'par_e_a_mesma_pessoa']);
        }

        $regra = new RegraDeServico($diasDaSemana, $periodos, $maximoNoMes, $umPorDia, $par?->id);
        $this->regras->gravar($organizacaoId, $membro->pessoaId, $regra);
        Log::info('escalas.regra_de_servico_definida', ['entity' => 'membro_ministerio', 'entity_id' => $membro->uuid, 'status' => 'ok']);

        return Resultado::ok($regra);
    }
}
