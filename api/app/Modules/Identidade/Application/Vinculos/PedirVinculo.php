<?php

namespace App\Modules\Identidade\Application\Vinculos;

use App\Modules\Identidade\Application\Actions\Resultado;
use App\Modules\Identidade\Application\Convites;
use App\Modules\Organizacao\Contracts\IgrejasPublicas;
use Illuminate\Support\Facades\Log;

/**
 * A conta pede vínculo à igreja (OIK-ADR-0003 §6). A organização vem sempre da igreja escolhida, nunca de
 * parâmetro. Até a secretaria decidir, a conta continua sem acesso nenhum.
 */
final readonly class PedirVinculo
{
    public function __construct(
        private IgrejasPublicas $igrejas,
        private PedidosVinculo $pedidos,
        private Convites $acessos,
    ) {}

    public function executar(int $contaId, string $igrejaUuid, string $nome, string $nascimento, ?string $mensagem): Resultado
    {
        $igreja = $this->igrejas->localizar($igrejaUuid);
        if ($igreja === null) {
            return Resultado::invalido(['igreja' => 'igreja_inexistente']);
        }

        return $this->acessos->naOrganizacao($igreja['organizacao_id'], $contaId, function () use ($igreja, $igrejaUuid, $contaId, $nome, $nascimento, $mensagem): Resultado {
            if ($this->acessos->contaTemAcesso($contaId)) {
                return Resultado::falha(409, 'ja_vinculado');
            }

            $uuid = $this->pedidos->criar($igreja['organizacao_id'], $igreja['id'], $contaId, $nome, $nascimento, $mensagem);
            if ($uuid === null) {
                return Resultado::falha(409, 'pedido_pendente');
            }

            Log::info('membro.vinculo_pedido', ['entity' => 'pedido_vinculo', 'entity_id' => $uuid, 'status' => 'pendente']);

            return Resultado::ok(['data' => [
                'id' => $uuid,
                'igreja' => ['id' => $igrejaUuid, 'nome' => $igreja['nome']],
                'estado' => 'pendente',
            ]], 201);
        });
    }
}
