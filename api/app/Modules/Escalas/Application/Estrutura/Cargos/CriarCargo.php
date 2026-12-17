<?php

namespace App\Modules\Escalas\Application\Estrutura\Cargos;

use App\Modules\Autorizacao\Contracts\AlcanceAtual;
use App\Modules\Escalas\Application\Estrutura\GestaoDaEstrutura;
use App\Modules\Escalas\Application\Resultado;
use Illuminate\Support\Facades\Log;

/** Cargo novo nasce vago, então só vai para o log: o que muda poder é a ocupação, que é auditada. */
final readonly class CriarCargo
{
    public function __construct(
        private AlcanceAtual $alcance,
        private GestaoDaEstrutura $gestao,
        private Cargos $cargos,
    ) {}

    public function executar(string $ministerioUuid, string $nome, bool $lideranca): Resultado
    {
        $ministerio = $this->gestao->ministerio($ministerioUuid);
        if ($ministerio instanceof Resultado) {
            return $ministerio;
        }

        $cargo = $this->cargos->criar($this->alcance->ator()->organizacaoId, $ministerio->id, $nome, $lideranca);
        Log::info('escalas.cargo_criado', ['entity' => 'cargo_ministerio', 'entity_id' => $cargo->uuid, 'lideranca' => $lideranca]);

        return Resultado::ok($cargo, 201);
    }
}
