<?php

namespace App\Modules\Escalas\Application\Estrutura\Delegacoes;

use App\Modules\Auditoria\Domain\EventoAuditoria;
use App\Modules\Avisos\Domain\TipoAviso;
use App\Modules\Escalas\Application\Estrutura\Ministerios\Ministerio;
use App\Modules\Escalas\Application\Estrutura\Ministerios\Ministerios;
use App\Modules\Escalas\Application\Resultado;

/** Retira "criar escala" na hora: vale no pedido seguinte do delegado (OIK-ADR-0017 §5). */
final readonly class RetirarDelegacao
{
    public function __construct(
        private Ministerios $ministerios,
        private Delegacoes $delegacoes,
        private RegistroDaDelegacao $registro,
    ) {}

    public function executar(int $organizacaoId, Ministerio $ministerio, string $delegacaoUuid): Resultado
    {
        $this->ministerios->travarEstrutura($organizacaoId);
        foreach ($this->delegacoes->doMinisterio($ministerio->id) as $delegacao) {
            if ($delegacao->uuid === $delegacaoUuid) {
                $this->retirar($ministerio, $delegacao);

                return Resultado::ok(status: 204);
            }
        }

        return Resultado::falha(404, 'delegacao_inexistente');
    }

    /** A Pessoa saiu do ministério: perde as delegações que dependiam disso, nele e nos sub-ministérios. */
    public function deQuemSaiu(Ministerio $ministerio, int $pessoaId): void
    {
        foreach ($this->delegacoes->daPessoa($pessoaId, $ministerio->id) as $delegacao) {
            if ($this->delegacoes->podeReceber($delegacao->ministerioId, $pessoaId)) {
                continue;
            }
            $origem = $delegacao->ministerioId === $ministerio->id ? $ministerio : $this->ministerios->porId($delegacao->ministerioId);
            if ($origem !== null) {
                $this->retirar($origem, $delegacao);
            }
        }
    }

    private function retirar(Ministerio $ministerio, Delegacao $delegacao): void
    {
        $this->delegacoes->retirar($delegacao->id);
        $this->registro->registrar(EventoAuditoria::DelegacaoRetirada, TipoAviso::DelegacaoRetirada, $ministerio, $delegacao);
    }
}
