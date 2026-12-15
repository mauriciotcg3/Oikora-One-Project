<?php

namespace App\Modules\Identidade\Presentation;

use App\Modules\Identidade\Application\Actions\Resultado;
use App\Modules\Identidade\Application\Vinculos\CriarPessoaDoPedidoAction;
use App\Modules\Identidade\Application\Vinculos\LigarPessoaAction;
use App\Modules\Identidade\Application\Vinculos\ListarPedidosVinculo;
use App\Modules\Identidade\Application\Vinculos\PedidosVinculo;
use App\Modules\Identidade\Application\Vinculos\PedirVinculo;
use App\Modules\Identidade\Application\Vinculos\RecusarPedidoAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Pedido de vínculo à igreja (OIK-SPEC-0006 T-05): a conta pede em `/conta`; a secretaria decide em `/painel`. */
final class PedidosVinculoController
{
    /** Pedidos da própria conta, do mais novo para o mais antigo. */
    public function meus(Request $request, PedidosVinculo $pedidos): JsonResponse
    {
        return new JsonResponse(['data' => $pedidos->daConta($this->contaId($request))]);
    }

    public function pedir(Request $request, PedirVinculo $pedir): JsonResponse
    {
        $dados = $request->validate([
            'igreja' => ['required', 'uuid'],
            'nome' => ['required', 'string', 'min:2', 'max:120'],
            'nascimento' => ['required', 'date_format:Y-m-d', 'after:1900-01-01', 'before_or_equal:today'],
            'mensagem' => ['sometimes', 'nullable', 'string', 'max:500'],
        ]);

        return $this->responder($pedir->executar(
            $this->contaId($request),
            $dados['igreja'],
            trim((string) preg_replace('/\s+/u', ' ', $dados['nome'])),
            $dados['nascimento'],
            $dados['mensagem'] ?? null,
        ));
    }

    /** Pedidos pendentes das igrejas em que a secretaria decide, com as Pessoas parecidas. */
    public function listar(Request $request, ListarPedidosVinculo $listar): JsonResponse
    {
        $dados = $request->validate([
            'pagina' => ['sometimes', 'integer', 'min:1'],
            'por_pagina' => ['sometimes', 'integer', Rule::in([25, 50, 100])],
        ]);
        if (! $listar->permitido()) {
            return new JsonResponse(['codigo' => 'authz.denied'], 403);
        }

        $pagina = (int) ($dados['pagina'] ?? 1);
        $porPagina = (int) ($dados['por_pagina'] ?? 25);
        $pedidos = $listar->executar($pagina, $porPagina);

        return new JsonResponse([
            'data' => $pedidos['itens'],
            'meta' => ['pagina' => $pagina, 'por_pagina' => $porPagina, 'total' => $pedidos['total']],
        ]);
    }

    public function ligar(Request $request, string $pedido, LigarPessoaAction $acao): JsonResponse
    {
        $dados = $request->validate(['pessoa' => ['required', 'uuid']]);

        return $this->responder($acao->executar($pedido, $dados['pessoa']));
    }

    public function criar(string $pedido, CriarPessoaDoPedidoAction $acao): JsonResponse
    {
        return $this->responder($acao->executar($pedido));
    }

    public function recusar(Request $request, string $pedido, RecusarPedidoAction $acao): JsonResponse
    {
        $dados = $request->validate(['motivo' => ['required', 'string', 'min:3', 'max:500']]);

        return $this->responder($acao->executar($pedido, $dados['motivo']));
    }

    private function contaId(Request $request): int
    {
        return (int) $request->user()?->getAuthIdentifier();
    }

    private function responder(Resultado $resultado): JsonResponse
    {
        if (isset($resultado->dados['erros'])) {
            /** @var array<string, string> $erros */
            $erros = $resultado->dados['erros'];

            throw ValidationException::withMessages($erros);
        }

        return new JsonResponse($resultado->sucesso() ? $resultado->dados : ['codigo' => $resultado->codigo], $resultado->status);
    }
}
