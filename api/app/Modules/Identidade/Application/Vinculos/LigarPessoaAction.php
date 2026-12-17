<?php

namespace App\Modules\Identidade\Application\Vinculos;

use App\Modules\Auditoria\Application\AuditaCom;
use App\Modules\Auditoria\Domain\EventoAuditoria;
use App\Modules\Autorizacao\Application\RequerPermissao;
use App\Modules\Autorizacao\Domain\Permissao;
use App\Modules\Identidade\Application\Actions\Resultado;
use App\Modules\Identidade\Application\Convites;
use App\Modules\Pessoas\Contracts\PessoasParaVinculo;

/** Liga o pedido a uma Pessoa da igreja que ainda não tem conta (OIK-ADR-0003 §6; BR-002). */
#[RequerPermissao(Permissao::VinculosDecidir)]
#[AuditaCom(EventoAuditoria::VinculoAprovado)]
final readonly class LigarPessoaAction
{
    public function __construct(
        private DecisaoDoPedido $decisao,
        private PessoasParaVinculo $pessoas,
        private Convites $acessos,
    ) {}

    public function executar(string $pedidoUuid, string $pessoaUuid): Resultado
    {
        return $this->decisao->decidir($pedidoUuid, function (PedidoDeVinculo $pedido) use ($pessoaUuid): Resultado {
            $pessoaId = $this->pessoas->daIgreja($pedido->igrejaId, $pessoaUuid);

            return match (true) {
                $pessoaId === null => Resultado::invalido(['pessoa' => 'pessoa_inexistente']),
                $this->acessos->contaTemAcesso($pedido->contaId) => Resultado::falha(409, 'conta_ja_tem_acesso'),
                $this->acessos->pessoaTemAcesso($pessoaId) => Resultado::falha(409, 'pessoa_ja_tem_conta'),
                default => $this->decisao->aprovar($pedido, ['id' => $pessoaId, 'uuid' => $pessoaUuid], pessoaCriada: false),
            };
        });
    }
}
