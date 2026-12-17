<?php

namespace App\Modules\Escalas\Application\Estrutura\Cargos;

use App\Modules\Auditoria\Application\AuditaCom;
use App\Modules\Auditoria\Domain\EventoAuditoria;
use App\Modules\Autorizacao\Application\RequerPermissao;
use App\Modules\Autorizacao\Contracts\AlcanceAtual;
use App\Modules\Autorizacao\Domain\Permissao;
use App\Modules\Escalas\Application\Estrutura\GestaoDaEstrutura;
use App\Modules\Escalas\Application\Estrutura\Ministerios\Ministerios;
use App\Modules\Escalas\Application\Resultado;
use Illuminate\Support\Facades\Log;

/** Altera nome e liderança. Mudar a liderança de um cargo ocupado muda o que o ocupante pode: é auditado. */
#[RequerPermissao(Permissao::MinisteriosGerir)]
#[AuditaCom(EventoAuditoria::CargoOcupado)]
final readonly class AlterarCargo
{
    public function __construct(
        private AlcanceAtual $alcance,
        private GestaoDaEstrutura $gestao,
        private Ministerios $ministerios,
        private Cargos $cargos,
        private Ocupacao $ocupacao,
    ) {}

    public function executar(string $cargoUuid, string $nome, bool $lideranca): Resultado
    {
        $this->ministerios->travarEstrutura($this->alcance->ator()->organizacaoId);
        $encontrado = $this->gestao->cargo($cargoUuid);
        if ($encontrado instanceof Resultado) {
            return $encontrado;
        }

        [$cargo, $ministerio] = $encontrado;
        $this->cargos->alterar($cargo->id, $nome, $lideranca);
        if ($cargo->lideranca !== $lideranca) {
            $this->ocupacao->liderancaMudou($cargo, $ministerio, $lideranca);
        }
        Log::info('escalas.cargo_alterado', ['entity' => 'cargo_ministerio', 'entity_id' => $cargo->uuid, 'lideranca' => $lideranca]);

        return Resultado::ok(new Cargo($cargo->id, $cargo->uuid, $cargo->ministerioId, $nome, $lideranca, $cargo->ocupanteId));
    }
}
