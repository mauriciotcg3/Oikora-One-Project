<?php

namespace App\Modules\Escalas\Application\Estrutura;

use App\Modules\Auditoria\Application\AuditaCom;
use App\Modules\Auditoria\Domain\EventoAuditoria;
use App\Modules\Autorizacao\Application\RequerPermissao;
use App\Modules\Autorizacao\Contracts\AlcanceAtual;
use App\Modules\Autorizacao\Domain\Permissao;
use App\Modules\Escalas\Application\Estrutura\Cargos\Cargos;
use App\Modules\Escalas\Application\Estrutura\Cargos\Ocupacao;
use App\Modules\Escalas\Application\Estrutura\Ministerios\Ministerio;
use App\Modules\Escalas\Application\Estrutura\Ministerios\Ministerios;
use App\Modules\Escalas\Application\Resultado;

/**
 * Exclui o ministério com os cargos e membros, retirando antes cada ocupante (aviso e auditoria). Com
 * sub-ministérios ativos, recusa (RN-24). A confirmação pelo nome, de RN-15, chega com as escalas (T-12).
 */
#[RequerPermissao(Permissao::MinisteriosGerir)]
#[AuditaCom(EventoAuditoria::MinisterioExcluido)]
final readonly class ExcluirMinisterio
{
    public function __construct(
        private AlcanceAtual $alcance,
        private GestaoDaEstrutura $gestao,
        private Ministerios $ministerios,
        private Cargos $cargos,
        private Ocupacao $ocupacao,
        private RegistroDoMinisterio $registro,
    ) {}

    public function executar(string $uuid): Resultado
    {
        $this->ministerios->travarEstrutura($this->alcance->ator()->organizacaoId);
        $ministerio = $this->gestao->ministerio($uuid);
        if ($ministerio instanceof Resultado) {
            return $ministerio;
        }

        $ativos = array_values(array_filter($this->ministerios->subministerios($ministerio->id), static fn (Ministerio $filho): bool => $filho->ativo));
        if ($ativos !== []) {
            return Resultado::falha(422, 'tem_subministerios_ativos', $ativos);
        }

        foreach ($this->cargos->doMinisterio($ministerio->id) as $cargo) {
            $this->ocupacao->definir($cargo, $ministerio, null);
        }
        $pai = $ministerio->paiId === null ? null : $this->ministerios->porId($ministerio->paiId);
        $this->ministerios->excluir($ministerio->id);
        $this->registro->registrar(EventoAuditoria::MinisterioExcluido, $ministerio, ['ministerio_pai_id' => $pai?->uuid]);

        return Resultado::ok(status: 204);
    }
}
