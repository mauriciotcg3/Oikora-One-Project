<?php

namespace App\Modules\Escalas\Application\Estrutura\Ministerios;

use App\Modules\Auditoria\Application\AuditaCom;
use App\Modules\Auditoria\Domain\EventoAuditoria;
use App\Modules\Autorizacao\Application\RequerPermissao;
use App\Modules\Autorizacao\Contracts\AlcanceAtual;
use App\Modules\Autorizacao\Domain\Permissao;
use App\Modules\Escalas\Application\Estrutura\GestaoDaEstrutura;
use App\Modules\Escalas\Application\Estrutura\RegistroDoMinisterio;
use App\Modules\Escalas\Application\Resultado;

#[RequerPermissao(Permissao::MinisteriosGerir)]
#[AuditaCom(EventoAuditoria::MinisterioCriado)]
final readonly class CriarMinisterio
{
    public function __construct(
        private AlcanceAtual $alcance,
        private GestaoDaEstrutura $gestao,
        private Ministerios $ministerios,
        private ConferenciaDoMinisterio $conferencia,
        private RegistroDoMinisterio $registro,
    ) {}

    public function executar(int $igrejaId, DadosDoMinisterio $dados): Resultado
    {
        $negado = $this->gestao->negadoNaIgreja($igrejaId);
        if ($negado !== null) {
            return $negado;
        }

        $organizacaoId = $this->alcance->ator()->organizacaoId;
        $this->ministerios->travarEstrutura($organizacaoId);
        $pai = $dados->paiUuid === null ? null : $this->ministerios->porUuid($dados->paiUuid);
        $erros = $this->conferencia->erros($igrejaId, $dados, $pai, null, ativo: true);
        if ($erros !== []) {
            return Resultado::invalido($erros);
        }

        $ministerio = $this->ministerios->criar($organizacaoId, $igrejaId, $pai?->id, $dados);
        $this->registro->registrar(EventoAuditoria::MinisterioCriado, $ministerio, ['ministerio_pai_id' => $pai?->uuid]);

        return Resultado::ok($ministerio, 201);
    }
}
