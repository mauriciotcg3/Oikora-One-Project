<?php

namespace App\Modules\Programacao\Presentation;

use App\Modules\Autorizacao\Contracts\AlcanceAtual;
use App\Modules\Organizacao\Contracts\ConsultaOrganizacoes;
use App\Modules\Programacao\Application\DiasBloqueados\BloquearPeriodoAction;
use App\Modules\Programacao\Application\DiasBloqueados\DesbloquearPeriodoAction;
use App\Modules\Programacao\Application\DiasBloqueados\DiasBloqueados;
use App\Modules\Programacao\Domain\PeriodoSemCulto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Dias sem culto no painel (OIK-SPEC-0006 T-06; RN-16). */
final readonly class DiasBloqueadosController
{
    public function __construct(private Respostas $respostas) {}

    /** Bloqueios em vigor e futuros, das igrejas da pessoa e os de todas as igrejas. */
    public function listar(AlcanceAtual $alcance, ConsultaOrganizacoes $organizacoes, DiasBloqueados $bloqueios): JsonResponse
    {
        $igrejas = $this->respostas->igrejasVisiveis(null);
        if ($igrejas === null) {
            return $this->respostas->negado();
        }
        $hoje = now($organizacoes->perfilDeEnvio($alcance->ator()->organizacaoId)->fuso)->toDateString();

        return new JsonResponse(['data' => $this->respostas->bloqueios($bloqueios->noPeriodo($igrejas, $hoje, null))]);
    }

    /**
     * Bloqueia o período. `igreja` null vale para todas. Havendo cultos, responde 409 com a lista até vir
     * `confirmar`, que os cancela.
     */
    public function bloquear(Request $request, BloquearPeriodoAction $acao): JsonResponse
    {
        $dados = $request->validate([
            'igreja' => ['present', 'nullable', 'uuid'],
            'inicio' => ['required', 'date_format:Y-m-d'],
            'fim' => ['required', 'date_format:Y-m-d', 'after_or_equal:inicio'],
            'motivo' => ['required', 'string', 'max:200'],
            'confirmar' => ['sometimes', 'boolean'],
        ]);
        $resultado = $acao->executar(
            $dados['igreja'] === null ? null : $this->respostas->igreja($dados['igreja']),
            new PeriodoSemCulto($dados['inicio'], $dados['fim']),
            $dados['motivo'],
            (bool) ($dados['confirmar'] ?? false),
        );

        if ($resultado->codigo === 'cultos_no_periodo') {
            return new JsonResponse(['codigo' => $resultado->codigo, 'cultos' => $this->respostas->cultos($resultado->dados)], 409);
        }
        if (! $resultado->sucesso()) {
            return $this->respostas->recusa($resultado);
        }

        return new JsonResponse([
            'data' => $this->respostas->bloqueios([$resultado->dados['bloqueio']])[0],
            'meta' => ['cultos_cancelados' => $this->respostas->cultos($resultado->dados['cancelados'])],
        ], 201);
    }

    /** Libera o período. Os cultos cancelados não voltam. */
    public function desbloquear(string $bloqueio, DesbloquearPeriodoAction $acao): JsonResponse
    {
        $resultado = $acao->executar($bloqueio);

        return $resultado->sucesso() ? new JsonResponse(null, 204) : $this->respostas->recusa($resultado);
    }
}
