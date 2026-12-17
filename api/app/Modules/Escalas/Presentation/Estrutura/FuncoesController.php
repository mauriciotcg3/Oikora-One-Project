<?php

namespace App\Modules\Escalas\Presentation\Estrutura;

use App\Modules\Escalas\Application\Estrutura\Funcoes\DadosDaFuncao;
use App\Modules\Escalas\Application\Estrutura\Funcoes\Funcao;
use App\Modules\Escalas\Application\Estrutura\Funcoes\Funcoes;
use App\Modules\Escalas\Application\Estrutura\Funcoes\GestaoDeFuncoes;
use App\Modules\Escalas\Application\Resultado;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Funções do ministério, mantidas pelo líder na área do membro (OIK-SPEC-0006 T-10; RN-06). */
final readonly class FuncoesController
{
    use RespondeRecusa;

    public const REGRAS = [
        'nome' => ['required', 'string', 'min:2', 'max:80'],
        'descricao' => ['sometimes', 'nullable', 'string', 'max:500'],
        'qtd_padrao' => ['sometimes', 'integer', 'between:1,99'],
        'icone' => ['sometimes', 'nullable', 'string', 'max:40', 'regex:/^[a-z0-9_-]+$/'],
        'roteiro' => ['sometimes', 'nullable', 'string', 'max:5000'],
        'chegada_min' => ['sometimes', 'nullable', 'integer', 'between:0,600'],
        'ativa' => ['sometimes', 'boolean'],
    ];

    public function __construct(
        private MinisterioDoLider $lider,
        private GestaoDeFuncoes $gestao,
    ) {}

    /** Ativas e inativas, na ordem do ministério. */
    public function listar(string $ministerio, Funcoes $funcoes): JsonResponse
    {
        return new JsonResponse(['data' => array_map($this->formatar(...), $funcoes->doMinisterio($this->lider->ministerio($ministerio)->id))]);
    }

    /** A função nova entra no fim da ordem. `qtd_padrao` é quantas pessoas cada culto pede (padrão 1). */
    public function criar(Request $request, string $ministerio): JsonResponse
    {
        $dados = $request->validate(self::REGRAS);

        return $this->responder($this->gestao->criar($this->lider->membro()->organizacaoId, $this->lider->ministerio($ministerio), $this->dados($dados)));
    }

    /** Grava a função inteira. `ativa` false desativa, sem apagar. */
    public function alterar(Request $request, string $ministerio, string $funcao): JsonResponse
    {
        $dados = $request->validate(self::REGRAS);

        return $this->responder($this->gestao->alterar($this->lider->ministerio($ministerio), $funcao, $this->dados($dados)));
    }

    /** Todas as funções do ministério, na ordem nova. */
    public function ordenar(Request $request, string $ministerio): JsonResponse
    {
        $dados = $request->validate(['funcoes' => ['required', 'array'], 'funcoes.*' => ['uuid', 'distinct']]);
        /** @var list<string> $uuids */
        $uuids = array_values($dados['funcoes']);
        $resultado = $this->gestao->ordenar($this->lider->membro()->organizacaoId, $this->lider->ministerio($ministerio), $uuids);
        if (! is_array($resultado->dados)) {
            return $this->recusa($resultado);
        }

        /** @var list<Funcao> $funcoes */
        $funcoes = $resultado->dados;

        return new JsonResponse(['data' => array_map($this->formatar(...), $funcoes)]);
    }

    /** @param  array<string, mixed>  $dados */
    private function dados(array $dados): DadosDaFuncao
    {
        $texto = static fn (string $campo): ?string => isset($dados[$campo]) ? (string) $dados[$campo] : null;

        return new DadosDaFuncao(
            nome: (string) $dados['nome'],
            descricao: $texto('descricao'),
            quantidadePadrao: (int) ($dados['qtd_padrao'] ?? 1),
            icone: $texto('icone'),
            roteiro: $texto('roteiro'),
            chegadaEmMinutos: isset($dados['chegada_min']) ? (int) $dados['chegada_min'] : null,
            ativa: (bool) ($dados['ativa'] ?? true),
        );
    }

    private function responder(Resultado $resultado): JsonResponse
    {
        return $resultado->dados instanceof Funcao
            ? new JsonResponse(['data' => $this->formatar($resultado->dados)], $resultado->status)
            : $this->recusa($resultado);
    }

    /** @return array{uuid: string, nome: string, descricao: string|null, qtd_padrao: int, icone: string|null, roteiro: string|null, chegada_min: int|null, ativa: bool} */
    private function formatar(Funcao $funcao): array
    {
        return [
            'uuid' => $funcao->uuid,
            'nome' => $funcao->dados->nome,
            'descricao' => $funcao->dados->descricao,
            'qtd_padrao' => $funcao->dados->quantidadePadrao,
            'icone' => $funcao->dados->icone,
            'roteiro' => $funcao->dados->roteiro,
            'chegada_min' => $funcao->dados->chegadaEmMinutos,
            'ativa' => $funcao->dados->ativa,
        ];
    }
}
