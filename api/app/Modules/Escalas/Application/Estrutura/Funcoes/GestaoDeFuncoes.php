<?php

namespace App\Modules\Escalas\Application\Estrutura\Funcoes;

use App\Modules\Escalas\Application\Estrutura\Ministerios\Ministerio;
use App\Modules\Escalas\Application\Estrutura\Ministerios\Ministerios;
use App\Modules\Escalas\Application\Resultado;
use Illuminate\Support\Facades\Log;

/**
 * Funções do ministério, mantidas pelo líder (RN-06; a rota confere). Função não é excluída, só desativada: a
 * exclusão da que nunca foi usada depende das escalas (RN-15, T-12).
 */
final readonly class GestaoDeFuncoes
{
    public function __construct(
        private Ministerios $ministerios,
        private Funcoes $funcoes,
    ) {}

    public function criar(int $organizacaoId, Ministerio $ministerio, DadosDaFuncao $dados): Resultado
    {
        $this->ministerios->travarEstrutura($organizacaoId);
        $funcao = $this->funcoes->criar($organizacaoId, $ministerio->id, $dados);
        $this->registrar('ministerio.funcao_criada', $ministerio, ['funcao_id' => $funcao->uuid]);

        return Resultado::ok($funcao, 201);
    }

    public function alterar(Ministerio $ministerio, string $funcaoUuid, DadosDaFuncao $dados): Resultado
    {
        $antes = array_find($this->funcoes->doMinisterio($ministerio->id), static fn (Funcao $funcao): bool => $funcao->uuid === $funcaoUuid);
        if ($antes === null) {
            return Resultado::falha(404, 'funcao_inexistente');
        }

        $funcao = $this->funcoes->alterar($antes, $dados);
        $this->registrar('ministerio.funcao_alterada', $ministerio, ['funcao_id' => $funcaoUuid, 'ativa' => $dados->ativa]);

        return Resultado::ok($funcao);
    }

    /** @param  list<string>  $funcaoUuids  todas as do ministério, uma vez cada */
    public function ordenar(int $organizacaoId, Ministerio $ministerio, array $funcaoUuids): Resultado
    {
        $this->ministerios->travarEstrutura($organizacaoId);
        $ids = [];
        foreach ($this->funcoes->doMinisterio($ministerio->id) as $funcao) {
            $ids[$funcao->uuid] = $funcao->id;
        }
        if (count($funcaoUuids) !== count($ids) || array_diff($funcaoUuids, array_keys($ids)) !== []) {
            return Resultado::invalido(['funcoes' => 'funcoes_divergentes']);
        }

        $this->funcoes->ordenar(array_map(static fn (string $uuid): int => $ids[$uuid], $funcaoUuids));
        $this->registrar('ministerio.funcoes_ordenadas', $ministerio, ['contagem' => count($ids)]);

        return Resultado::ok($this->funcoes->doMinisterio($ministerio->id));
    }

    /** @param  array<string, bool|int|string>  $contexto */
    private function registrar(string $fato, Ministerio $ministerio, array $contexto): void
    {
        Log::info($fato, ['entity' => 'ministerio', 'entity_id' => $ministerio->uuid, 'status' => 'ok', ...$contexto]);
    }
}
