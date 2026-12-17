<?php

namespace App\Modules\Escalas\Application\Estrutura\Membros;

use App\Modules\Escalas\Application\Estrutura\Funcoes\Funcoes;
use App\Modules\Escalas\Application\Estrutura\Ministerios\Ministerio;
use App\Modules\Escalas\Application\Resultado;
use App\Modules\Escalas\Domain\Estrutura\NivelDaHabilidade;
use Illuminate\Support\Facades\Log;

/** Troca tudo o que o membro sabe no ministério. Só função do próprio ministério. */
final readonly class DefinirHabilidades
{
    public function __construct(
        private Membros $membros,
        private Funcoes $funcoes,
        private Habilidades $habilidades,
    ) {}

    /** @param  array<string, NivelDaHabilidade>  $niveis  uuid da função → nível */
    public function executar(int $organizacaoId, Ministerio $ministerio, string $membroUuid, array $niveis): Resultado
    {
        $membro = $this->membros->porUuid($ministerio->id, $membroUuid);
        if ($membro === null) {
            return Resultado::falha(404, 'membro_inexistente');
        }

        $porId = [];
        foreach ($this->funcoes->doMinisterio($ministerio->id) as $funcao) {
            if (isset($niveis[$funcao->uuid])) {
                $porId[$funcao->id] = $niveis[$funcao->uuid];
            }
        }
        if (count($porId) !== count($niveis)) {
            return Resultado::invalido(['habilidades' => 'funcao_inexistente']);
        }

        $this->habilidades->definir($organizacaoId, $membro->id, $porId);
        Log::info('ministerio.habilidades_definidas', [
            'entity' => 'ministerio', 'entity_id' => $ministerio->uuid, 'membro_id' => $membro->uuid, 'contagem' => count($porId), 'status' => 'ok',
        ]);

        return Resultado::ok($membro);
    }
}
