<?php

namespace App\Modules\Escalas\Presentation\Estrutura;

use App\Modules\Escalas\Application\Estrutura\ExcluirMinisterio;
use App\Modules\Escalas\Application\Estrutura\GestaoDaEstrutura;
use App\Modules\Escalas\Application\Estrutura\Ministerios\AlterarMinisterio;
use App\Modules\Escalas\Application\Estrutura\Ministerios\CriarMinisterio;
use App\Modules\Escalas\Application\Estrutura\Ministerios\DadosDoMinisterio;
use App\Modules\Escalas\Application\Estrutura\Ministerios\Ministerio;
use App\Modules\Escalas\Application\Estrutura\Ministerios\Ministerios;
use App\Modules\Escalas\Application\Resultado;
use App\Modules\Organizacao\Contracts\CatalogoIgrejas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Ministérios no painel da secretaria (OIK-SPEC-0006 T-07; plan.md §3). */
final readonly class MinisteriosController
{
    use RespondeRecusa;

    public const REGRAS = [
        'nome' => ['required', 'string', 'min:2', 'max:80'],
        'descricao' => ['sometimes', 'nullable', 'string', 'max:500'],
        'cor' => ['sometimes', 'nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
        'pai' => ['sometimes', 'nullable', 'uuid'],
        'troca_aprovacao' => ['sometimes', 'boolean'],
        'usa_repertorio' => ['sometimes', 'boolean'],
    ];

    public function __construct(
        private Ministerios $ministerios,
        private CatalogoIgrejas $igrejas,
    ) {}

    /** Ministérios ativos e inativos das igrejas em que a pessoa os gere. */
    public function listar(Request $request, GestaoDaEstrutura $gestao): JsonResponse
    {
        $dados = $request->validate(['igreja' => ['sometimes', 'nullable', 'uuid']]);
        if (isset($dados['igreja'])) {
            $igreja = $this->igreja($dados['igreja']);
            $igrejas = $gestao->negadoNaIgreja($igreja) ?? [$igreja];
        } else {
            $igrejas = $gestao->igrejas();
        }

        return $igrejas instanceof Resultado
            ? $this->recusa($igrejas)
            : new JsonResponse(['data' => $this->formatar($this->ministerios->dasIgrejas($igrejas))]);
    }

    public function criar(Request $request, CriarMinisterio $criar): JsonResponse
    {
        $dados = $request->validate(['igreja' => ['required', 'uuid'], ...self::REGRAS]);

        return $this->responder($criar->executar($this->igreja($dados['igreja']), $this->dados($dados)));
    }

    /**
     * Grava o ministério inteiro: campo opcional que não vier é limpo, menos `ativo`, que fica como está.
     * Com sub-ministérios ativos, `ativo: false` responde 422 com a lista deles.
     */
    public function alterar(Request $request, string $ministerio, AlterarMinisterio $alterar): JsonResponse
    {
        $dados = $request->validate(['ativo' => ['sometimes', 'boolean'], ...self::REGRAS]);

        return $this->responder($alterar->executar($ministerio, $this->dados($dados)));
    }

    /** Exclui com os cargos e membros. Com sub-ministérios ativos, responde 422 com a lista deles. */
    public function excluir(string $ministerio, ExcluirMinisterio $excluir): JsonResponse
    {
        $resultado = $excluir->executar($ministerio);

        return $resultado->sucesso() ? new JsonResponse(null, 204) : $this->responder($resultado);
    }

    private function igreja(string $uuid): int
    {
        return $this->igrejas->igrejaPorUuid($uuid) ?? throw ValidationException::withMessages(['igreja' => 'igreja_inexistente']);
    }

    /** @param  array<string, mixed>  $dados */
    private function dados(array $dados): DadosDoMinisterio
    {
        return new DadosDoMinisterio(
            nome: (string) $dados['nome'],
            descricao: isset($dados['descricao']) ? (string) $dados['descricao'] : null,
            cor: isset($dados['cor']) ? strtolower((string) $dados['cor']) : null,
            paiUuid: isset($dados['pai']) ? (string) $dados['pai'] : null,
            trocaAprovacao: (bool) ($dados['troca_aprovacao'] ?? false),
            usaRepertorio: (bool) ($dados['usa_repertorio'] ?? false),
            ativo: isset($dados['ativo']) ? (bool) $dados['ativo'] : null,
        );
    }

    private function responder(Resultado $resultado): JsonResponse
    {
        if ($resultado->dados instanceof Ministerio) {
            return new JsonResponse(['data' => $this->formatar([$resultado->dados])[0]], $resultado->status);
        }
        if ($resultado->codigo === 'tem_subministerios_ativos') {
            /** @var list<Ministerio> $filhos */
            $filhos = $resultado->dados;

            return new JsonResponse([
                'codigo' => $resultado->codigo,
                'subministerios' => array_map(static fn (Ministerio $filho): array => ['uuid' => $filho->uuid, 'nome' => $filho->nome], $filhos),
            ], 422);
        }

        return $this->recusa($resultado);
    }

    /**
     * @param  list<Ministerio>  $ministerios
     * @return list<array{uuid: string, igreja: array{uuid: string, nome: string}|null, pai: array{uuid: string, nome: string}|null, nome: string, descricao: string|null, cor: string|null, troca_aprovacao: bool, usa_repertorio: bool, ativo: bool}>
     */
    private function formatar(array $ministerios): array
    {
        $igrejas = $this->igrejas->resumo(array_values(array_unique(array_map(static fn (Ministerio $ministerio): int => $ministerio->igrejaId, $ministerios))));
        $porId = [];
        foreach ($ministerios as $ministerio) {
            $porId[$ministerio->id] = $ministerio;
        }

        return array_map(function (Ministerio $ministerio) use ($igrejas, $porId): array {
            $pai = $ministerio->paiId === null ? null : ($porId[$ministerio->paiId] ?? $this->ministerios->porId($ministerio->paiId));

            return [
                'uuid' => $ministerio->uuid,
                'igreja' => $igrejas[$ministerio->igrejaId] ?? null,
                'pai' => $pai === null ? null : ['uuid' => $pai->uuid, 'nome' => $pai->nome],
                'nome' => $ministerio->nome,
                'descricao' => $ministerio->descricao,
                'cor' => $ministerio->cor,
                'troca_aprovacao' => $ministerio->trocaAprovacao,
                'usa_repertorio' => $ministerio->usaRepertorio,
                'ativo' => $ministerio->ativo,
            ];
        }, $ministerios);
    }
}
