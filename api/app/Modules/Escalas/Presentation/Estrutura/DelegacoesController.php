<?php

namespace App\Modules\Escalas\Presentation\Estrutura;

use App\Modules\Escalas\Application\Estrutura\Delegacoes\ConcederDelegacao;
use App\Modules\Escalas\Application\Estrutura\Delegacoes\Delegacao;
use App\Modules\Escalas\Application\Estrutura\Delegacoes\Delegacoes;
use App\Modules\Escalas\Application\Estrutura\Delegacoes\RetirarDelegacao;
use App\Modules\Pessoas\Contracts\ExibicaoDaPessoa;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Quem o líder deixou montar a escala, na área do membro (OIK-SPEC-0006 T-09; RN-05, RN-06). */
final readonly class DelegacoesController
{
    use RespondeRecusa;

    public function __construct(
        private MinisterioDoLider $lider,
        private ExibicaoDaPessoa $pessoas,
    ) {}

    public function listar(string $ministerio, Delegacoes $delegacoes): JsonResponse
    {
        return new JsonResponse(['data' => $this->formatar($delegacoes->doMinisterio($this->lider->ministerio($ministerio)->id))]);
    }

    /** Só a membro do ministério ou do pai dele. Repetir devolve a delegação que já existe. */
    public function conceder(Request $request, string $ministerio, ConcederDelegacao $conceder): JsonResponse
    {
        $dados = $request->validate(['pessoa' => ['required', 'uuid']]);
        $resultado = $conceder->executar($this->lider->membro(), $this->lider->ministerio($ministerio), $dados['pessoa']);

        return $resultado->dados instanceof Delegacao
            ? new JsonResponse(['data' => $this->formatar([$resultado->dados])[0]], $resultado->status)
            : $this->recusa($resultado);
    }

    /** O delegado perde o acesso no pedido seguinte. */
    public function retirar(string $ministerio, string $delegacao, RetirarDelegacao $retirar): JsonResponse
    {
        $resultado = $retirar->executar($this->lider->membro()->organizacaoId, $this->lider->ministerio($ministerio), $delegacao);

        return $resultado->sucesso() ? new JsonResponse(null, 204) : $this->recusa($resultado);
    }

    /**
     * @param  list<Delegacao>  $delegacoes
     * @return list<array{uuid: string, pessoa: array{uuid: string, nome: string}, concedida_em: string}>
     */
    private function formatar(array $delegacoes): array
    {
        $pessoas = $this->pessoas->de(array_map(static fn (Delegacao $delegacao): int => $delegacao->pessoaId, $delegacoes));
        $formatadas = [];
        foreach ($delegacoes as $delegacao) {
            $pessoa = $pessoas[$delegacao->pessoaId] ?? null;
            // Pessoa na lixeira não aparece.
            if ($pessoa !== null) {
                $formatadas[] = [
                    'uuid' => $delegacao->uuid,
                    'pessoa' => ['uuid' => $pessoa->uuid, 'nome' => $pessoa->nome],
                    'concedida_em' => $delegacao->concedidaEm->toIso8601String(),
                ];
            }
        }

        return $formatadas;
    }
}
