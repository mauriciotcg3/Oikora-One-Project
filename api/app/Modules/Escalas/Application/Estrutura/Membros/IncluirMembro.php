<?php

namespace App\Modules\Escalas\Application\Estrutura\Membros;

use App\Modules\Escalas\Application\Estrutura\Ministerios\Ministerio;
use App\Modules\Escalas\Application\Resultado;
use App\Modules\Pessoas\Contracts\ExibicaoDaPessoa;
use Illuminate\Support\Facades\Log;

/**
 * Inclui no ministério uma Pessoa da organização, mesmo sem conta e de outra igreja (P2 FR-011). Serve ao líder
 * e à secretaria: quem chama já conferiu o alcance no ministério. Incluir de novo devolve quem já estava.
 */
final readonly class IncluirMembro
{
    public function __construct(
        private ExibicaoDaPessoa $pessoas,
        private Membros $membros,
    ) {}

    public function executar(int $organizacaoId, Ministerio $ministerio, string $pessoaUuid): Resultado
    {
        $pessoa = $this->pessoas->porUuid($pessoaUuid);
        if ($pessoa === null) {
            return Resultado::invalido(['pessoa' => 'pessoa_inexistente']);
        }

        $novo = $this->membros->incluir($organizacaoId, $ministerio->id, $pessoa->id);
        if ($novo !== null) {
            Log::info('ministerio.membro_incluido', ['entity' => 'ministerio', 'entity_id' => $ministerio->uuid, 'membro_id' => $novo->uuid, 'status' => 'ok']);

            return Resultado::ok($novo, 201);
        }

        $atual = array_find($this->membros->doMinisterio($ministerio->id), static fn (Membro $membro): bool => $membro->pessoaId === $pessoa->id);

        return Resultado::ok($atual);
    }
}
