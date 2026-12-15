<?php

namespace App\Modules\Identidade\Application\Vinculos;

use App\Modules\Auditoria\Application\Auditoria;
use App\Modules\Auditoria\Domain\EventoAuditoria;
use App\Modules\Autorizacao\Contracts\AlcanceAtual;
use App\Modules\Autorizacao\Domain\Permissao;
use App\Modules\Avisos\Contracts\Avisos;
use App\Modules\Avisos\Contracts\Destinatario;
use App\Modules\Avisos\Contracts\Referencia;
use App\Modules\Avisos\Domain\TipoAviso;
use App\Modules\Identidade\Application\Actions\Resultado;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** O que ligar, criar e recusar têm em comum: quem pode decidir, o pedido bloqueado e o registro da decisão. */
final readonly class DecisaoDoPedido
{
    public function __construct(
        private AlcanceAtual $alcance,
        private PedidosVinculo $pedidos,
        private Avisos $avisos,
        private Auditoria $auditoria,
    ) {}

    /** @param  Closure(PedidoDeVinculo): Resultado  $acao */
    public function decidir(string $pedidoUuid, Closure $acao): Resultado
    {
        $igrejas = $this->alcance->igrejasCom(Permissao::VinculosDecidir);
        if ($igrejas === []) {
            Log::info('authz.denied', ['permissao' => Permissao::VinculosDecidir->value]);

            return Resultado::falha(403, 'authz.denied');
        }

        try {
            return DB::transaction(function () use ($pedidoUuid, $igrejas, $acao): Resultado {
                $pedido = $this->pedidos->bloquear($pedidoUuid);

                // De outra igreja, para esta secretaria o pedido não existe.
                if ($pedido === null || ! in_array($pedido->igrejaId, $igrejas, true)) {
                    return Resultado::falha(404, 'pedido_inexistente');
                }

                return $pedido->pendente() ? $acao($pedido) : Resultado::falha(409, 'pedido_ja_decidido');
            });
        } catch (UniqueConstraintViolationException) {
            // A conta ou a Pessoa ganhou acesso ao mesmo tempo: nada do que esta decisão gravou fica.
            return Resultado::falha(409, 'vinculo_em_conflito');
        }
    }

    /** @param  array{id: int, uuid: string}  $pessoa */
    public function aprovar(PedidoDeVinculo $pedido, array $pessoa, bool $pessoaCriada): Resultado
    {
        $acessoId = $this->pedidos->criarAcesso($pedido->organizacaoId, $pedido->contaId, $pessoa['id']);
        $this->pedidos->aprovar($pedido->id, $acessoId, $this->alcance->ator()->acessoId);
        $this->registrar($pedido, EventoAuditoria::VinculoAprovado, 'aprovado', [
            'pedido_id' => $pedido->uuid,
            'pessoa_id' => $pessoa['uuid'],
            'pessoa_criada' => $pessoaCriada,
        ]);

        return Resultado::ok(['data' => ['uuid' => $pedido->uuid, 'estado' => 'aprovado', 'pessoa' => ['uuid' => $pessoa['uuid']]]]);
    }

    public function recusar(PedidoDeVinculo $pedido, string $motivo): Resultado
    {
        $this->pedidos->recusar($pedido->id, $motivo, $this->alcance->ator()->acessoId);
        $this->registrar($pedido, EventoAuditoria::VinculoRecusado, 'recusado', ['pedido_id' => $pedido->uuid]);

        return Resultado::ok(['data' => ['uuid' => $pedido->uuid, 'estado' => 'recusado', 'pessoa' => null]]);
    }

    /** @param  array<string, bool|string>  $metadados */
    private function registrar(PedidoDeVinculo $pedido, EventoAuditoria $evento, string $estado, array $metadados): void
    {
        $ator = $this->alcance->ator();
        $this->avisos->registrar(
            TipoAviso::VinculoDecidido,
            [Destinatario::conta($pedido->contaId)],
            new Referencia('pedido_vinculo', $pedido->uuid),
        );
        $this->auditoria->registrar(
            evento: $evento,
            organizacaoId: $pedido->organizacaoId,
            alvoTipo: 'pedido_vinculo',
            alvoId: $pedido->uuid,
            acessoId: $ator->acessoId,
            contaId: $ator->contaId,
            igrejaId: $pedido->igrejaId,
            metadados: $metadados,
        );
        Log::info($evento->value, ['entity' => 'pedido_vinculo', 'entity_id' => $pedido->uuid, 'status' => $estado]);
    }
}
