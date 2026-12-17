<?php

namespace App\Modules\Identidade\Application\Vinculos;

use App\Modules\Auditoria\Application\AuditaCom;
use App\Modules\Auditoria\Domain\EventoAuditoria;
use App\Modules\Autorizacao\Application\RequerPermissao;
use App\Modules\Autorizacao\Contracts\AlcanceAtual;
use App\Modules\Autorizacao\Domain\Permissao;
use App\Modules\Identidade\Application\Actions\Resultado;
use App\Modules\Identidade\Application\Convites;
use App\Modules\Pessoas\Contracts\PessoasParaVinculo;

/** Cria a Pessoa com o que foi pedido e os contatos verificados da conta, e liga as duas (OIK-ADR-0003 §6). */
#[RequerPermissao(Permissao::VinculosDecidir)]
#[AuditaCom(EventoAuditoria::VinculoAprovado)]
final readonly class CriarPessoaDoPedidoAction
{
    public function __construct(
        private AlcanceAtual $alcance,
        private DecisaoDoPedido $decisao,
        private PedidosVinculo $pedidos,
        private PessoasParaVinculo $pessoas,
        private Convites $acessos,
    ) {}

    public function executar(string $pedidoUuid): Resultado
    {
        return $this->decisao->decidir($pedidoUuid, function (PedidoDeVinculo $pedido): Resultado {
            if ($this->acessos->contaTemAcesso($pedido->contaId)) {
                return Resultado::falha(409, 'conta_ja_tem_acesso');
            }

            $contatos = $this->pedidos->contatos([$pedido->contaId])[$pedido->contaId] ?? null;
            $pessoa = $this->pessoas->criar(
                $pedido->organizacaoId,
                $pedido->igrejaId,
                $pedido->nome,
                $pedido->nascimento,
                $contatos?->emailConfiavel(),
                $contatos?->celularConfiavel(),
                $this->alcance->ator()->acessoId,
            );

            return $this->decisao->aprovar($pedido, $pessoa, pessoaCriada: true);
        });
    }
}
