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

/** Exclui o cargo, retirando antes o ocupante (aviso e auditoria). Ele continua membro do ministério. */
#[RequerPermissao(Permissao::MinisteriosGerir)]
#[AuditaCom(EventoAuditoria::CargoDesocupado)]
final readonly class ExcluirCargo
{
    public function __construct(
        private AlcanceAtual $alcance,
        private GestaoDaEstrutura $gestao,
        private Ministerios $ministerios,
        private Cargos $cargos,
        private Ocupacao $ocupacao,
    ) {}

    public function executar(string $cargoUuid): Resultado
    {
        $this->ministerios->travarEstrutura($this->alcance->ator()->organizacaoId);
        $encontrado = $this->gestao->cargo($cargoUuid);
        if ($encontrado instanceof Resultado) {
            return $encontrado;
        }

        [$cargo, $ministerio] = $encontrado;
        $this->ocupacao->definir($cargo, $ministerio, null);
        $this->cargos->excluir($cargo->id);
        Log::info('escalas.cargo_excluido', ['entity' => 'cargo_ministerio', 'entity_id' => $cargo->uuid, 'lideranca' => $cargo->lideranca]);

        return Resultado::ok(status: 204);
    }
}
