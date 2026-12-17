<?php

namespace App\Modules\Escalas\Application\Estrutura\Membros;

use App\Modules\Escalas\Application\Estrutura\Delegacoes\RetirarDelegacao;
use App\Modules\Escalas\Application\Estrutura\Ministerios\Ministerio;
use App\Modules\Escalas\Application\Estrutura\Ministerios\Ministerios;
use App\Modules\Escalas\Application\Resultado;
use Illuminate\Support\Facades\Log;

/**
 * Encerra a participação e retira as delegações que dependiam dela (RN-05). Quem ocupa cargo do ministério é
 * membro por isso (RN-04): antes, a secretaria troca o ocupante.
 */
final readonly class RemoverMembro
{
    public function __construct(
        private Ministerios $ministerios,
        private Membros $membros,
        private RetirarDelegacao $delegacoes,
    ) {}

    public function executar(int $organizacaoId, Ministerio $ministerio, string $membroUuid): Resultado
    {
        $this->ministerios->travarEstrutura($organizacaoId);
        $membro = $this->membros->porUuid($ministerio->id, $membroUuid);
        if ($membro === null) {
            return Resultado::falha(404, 'membro_inexistente');
        }
        if ($this->membros->ocupaCargo($membro)) {
            return Resultado::falha(422, 'membro_ocupa_cargo');
        }

        $this->membros->encerrar($membro->id);
        $this->delegacoes->deQuemSaiu($ministerio, $membro->pessoaId);
        Log::info('ministerio.membro_removido', ['entity' => 'ministerio', 'entity_id' => $ministerio->uuid, 'membro_id' => $membro->uuid, 'status' => 'ok']);

        return Resultado::ok(status: 204);
    }
}
