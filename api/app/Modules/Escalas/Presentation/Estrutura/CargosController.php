<?php

namespace App\Modules\Escalas\Presentation\Estrutura;

use App\Modules\Escalas\Application\Estrutura\Cargos\AlterarCargo;
use App\Modules\Escalas\Application\Estrutura\Cargos\Cargo;
use App\Modules\Escalas\Application\Estrutura\Cargos\Cargos;
use App\Modules\Escalas\Application\Estrutura\Cargos\CriarCargo;
use App\Modules\Escalas\Application\Estrutura\Cargos\DefinirOcupante;
use App\Modules\Escalas\Application\Estrutura\Cargos\ExcluirCargo;
use App\Modules\Escalas\Application\Estrutura\GestaoDaEstrutura;
use App\Modules\Escalas\Application\Resultado;
use App\Modules\Pessoas\Contracts\ContatosDaPessoa;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Cargos do ministério e quem os ocupa, no painel da secretaria (OIK-SPEC-0006 T-07; RN-03, RN-04). */
final readonly class CargosController
{
    use RespondeRecusa;

    public const REGRAS = [
        'nome' => ['required', 'string', 'min:2', 'max:80'],
        'lideranca' => ['required', 'boolean'],
    ];

    public function __construct(private ContatosDaPessoa $pessoas) {}

    public function listar(string $ministerio, GestaoDaEstrutura $gestao, Cargos $cargos): JsonResponse
    {
        $encontrado = $gestao->ministerio($ministerio);

        return $encontrado instanceof Resultado
            ? $this->recusa($encontrado)
            : new JsonResponse(['data' => $this->formatar($cargos->doMinisterio($encontrado->id))]);
    }

    public function criar(Request $request, string $ministerio, CriarCargo $criar): JsonResponse
    {
        $dados = $request->validate(self::REGRAS);

        return $this->responder($criar->executar($ministerio, $dados['nome'], (bool) $dados['lideranca']));
    }

    public function alterar(Request $request, string $cargo, AlterarCargo $alterar): JsonResponse
    {
        $dados = $request->validate(self::REGRAS);

        return $this->responder($alterar->executar($cargo, $dados['nome'], (bool) $dados['lideranca']));
    }

    /** Exclui o cargo. O ocupante perde o cargo na hora e continua membro do ministério. */
    public function excluir(string $cargo, ExcluirCargo $excluir): JsonResponse
    {
        $resultado = $excluir->executar($cargo);

        return $resultado->sucesso() ? new JsonResponse(null, 204) : $this->recusa($resultado);
    }

    /** Põe a Pessoa no cargo, no lugar de quem estiver. `pessoa` null deixa o cargo vago. */
    public function ocupante(Request $request, string $cargo, DefinirOcupante $definir): JsonResponse
    {
        $dados = $request->validate(['pessoa' => ['present', 'nullable', 'uuid']]);

        return $this->responder($definir->executar($cargo, $dados['pessoa']));
    }

    private function responder(Resultado $resultado): JsonResponse
    {
        return $resultado->dados instanceof Cargo
            ? new JsonResponse(['data' => $this->formatar([$resultado->dados])[0]], $resultado->status)
            : $this->recusa($resultado);
    }

    /**
     * @param  list<Cargo>  $cargos
     * @return list<array{uuid: string, nome: string, lideranca: bool, ocupante: array{uuid: string|null, nome: string|null}|null}>
     */
    private function formatar(array $cargos): array
    {
        $nomes = $this->pessoas->nomes(array_values(array_unique(array_filter(array_map(static fn (Cargo $cargo): ?int => $cargo->ocupanteId, $cargos)))));

        return array_map(fn (Cargo $cargo): array => [
            'uuid' => $cargo->uuid,
            'nome' => $cargo->nome,
            'lideranca' => $cargo->lideranca,
            'ocupante' => $cargo->ocupanteId === null ? null : [
                'uuid' => $this->pessoas->uuid($cargo->ocupanteId),
                'nome' => $nomes[$cargo->ocupanteId] ?? null,
            ],
        ], $cargos);
    }
}
