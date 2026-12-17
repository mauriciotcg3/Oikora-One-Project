<?php

namespace App\Modules\Identidade\Application\Vinculos;

use App\Modules\Auditoria\Application\AuditaCom;
use App\Modules\Auditoria\Domain\EventoAuditoria;
use App\Modules\Autorizacao\Application\RequerPermissao;
use App\Modules\Autorizacao\Domain\Permissao;
use App\Modules\Identidade\Application\Actions\Resultado;

/** Recusa com motivo, que a pessoa lê no próprio pedido; ela pode pedir de novo (OIK-ADR-0003 §6). */
#[RequerPermissao(Permissao::VinculosDecidir)]
#[AuditaCom(EventoAuditoria::VinculoRecusado)]
final readonly class RecusarPedidoAction
{
    public function __construct(private DecisaoDoPedido $decisao) {}

    public function executar(string $pedidoUuid, string $motivo): Resultado
    {
        return $this->decisao->decidir(
            $pedidoUuid,
            fn (PedidoDeVinculo $pedido): Resultado => $this->decisao->recusar($pedido, $motivo),
        );
    }
}
