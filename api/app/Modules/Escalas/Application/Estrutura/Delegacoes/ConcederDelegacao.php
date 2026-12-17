<?php

namespace App\Modules\Escalas\Application\Estrutura\Delegacoes;

use App\Modules\Auditoria\Domain\EventoAuditoria;
use App\Modules\Avisos\Domain\TipoAviso;
use App\Modules\Escalas\Application\Estrutura\Ministerios\Ministerio;
use App\Modules\Escalas\Application\Estrutura\Ministerios\Ministerios;
use App\Modules\Escalas\Application\Resultado;
use App\Modules\Identidade\Contracts\MembroDaSessao;
use App\Modules\Pessoas\Contracts\ExibicaoDaPessoa;

/** O líder vigente permite que um membro do ministério, ou do pai, monte a escala (RN-05). A rota confere o líder. */
final readonly class ConcederDelegacao
{
    public function __construct(
        private Ministerios $ministerios,
        private Delegacoes $delegacoes,
        private ExibicaoDaPessoa $pessoas,
        private RegistroDaDelegacao $registro,
    ) {}

    public function executar(MembroDaSessao $lider, Ministerio $ministerio, string $pessoaUuid): Resultado
    {
        $this->ministerios->travarEstrutura($lider->organizacaoId);
        $pessoa = $this->pessoas->porUuid($pessoaUuid);
        if ($pessoa === null) {
            return Resultado::invalido(['pessoa' => 'pessoa_inexistente']);
        }
        if (! $this->delegacoes->podeReceber($ministerio->id, $pessoa->id)) {
            return Resultado::invalido(['pessoa' => 'pessoa_nao_e_membro']);
        }
        foreach ($this->delegacoes->doMinisterio($ministerio->id) as $vigente) {
            if ($vigente->pessoaId === $pessoa->id) {
                return Resultado::ok($vigente);
            }
        }

        $delegacao = $this->delegacoes->conceder($lider->organizacaoId, $ministerio->id, $pessoa->id, $lider->pessoaId);
        $this->registro->registrar(EventoAuditoria::DelegacaoConcedida, TipoAviso::DelegacaoConcedida, $ministerio, $delegacao);

        return Resultado::ok($delegacao, 201);
    }
}
