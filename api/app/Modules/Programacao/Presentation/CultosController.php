<?php

namespace App\Modules\Programacao\Presentation;

use App\Modules\Programacao\Application\Cultos\AlterarCulto;
use App\Modules\Programacao\Application\Cultos\CancelarCultoAction;
use App\Modules\Programacao\Application\Cultos\CriarCulto;
use App\Modules\Programacao\Application\Cultos\DadosDoCulto;
use App\Modules\Programacao\Application\DiasBloqueados\DiasBloqueados;
use App\Modules\Programacao\Application\Resultado;
use App\Modules\Programacao\Contracts\Culto;
use App\Modules\Programacao\Contracts\Cultos;
use App\Modules\Programacao\Domain\Feriados;
use App\Modules\Programacao\Domain\TipoCulto;
use DateTimeImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Cultos e agenda do mês no painel (OIK-SPEC-0006 T-06; plan.md §3). */
final readonly class CultosController
{
    public const REGRAS = [
        'titulo' => ['required', 'string', 'min:2', 'max:120'],
        'data' => ['required', 'date_format:Y-m-d'],
        'inicio' => ['required', 'date_format:H:i'],
        'fim' => ['sometimes', 'nullable', 'date_format:H:i', 'after:inicio'],
        'recado' => ['sometimes', 'nullable', 'string', 'max:500'],
    ];

    public function __construct(private Respostas $respostas) {}

    /** Cultos do mês, das igrejas em que a pessoa gere a programação. */
    public function listar(Request $request, Cultos $cultos): JsonResponse
    {
        $dados = $this->mesEIgreja($request);
        $igrejas = $this->respostas->igrejasVisiveis($dados['igreja'] ?? null);

        return $igrejas === null
            ? $this->respostas->negado()
            : new JsonResponse(['data' => $this->respostas->cultos($cultos->doMes($igrejas, $dados['mes']))]);
    }

    /** Agenda do mês: cultos, feriados nacionais e dias sem culto. */
    public function agenda(Request $request, Cultos $cultos, DiasBloqueados $bloqueios): JsonResponse
    {
        $dados = $this->mesEIgreja($request);
        $igrejas = $this->respostas->igrejasVisiveis($dados['igreja'] ?? null);
        if ($igrejas === null) {
            return $this->respostas->negado();
        }

        $mes = $dados['mes'];
        $primeiro = new DateTimeImmutable("{$mes}-01");

        return new JsonResponse(['data' => [
            'mes' => $mes,
            'cultos' => $this->respostas->cultos($cultos->doMes($igrejas, $mes)),
            'feriados' => Feriados::doMes($mes),
            'bloqueios' => $this->respostas->bloqueios($bloqueios->noPeriodo($igrejas, $primeiro->format('Y-m-d'), $primeiro->format('Y-m-t'))),
        ]]);
    }

    public function criar(Request $request, CriarCulto $criar): JsonResponse
    {
        $dados = $request->validate(['igreja' => ['required', 'uuid'], 'tipo' => ['required', Rule::enum(TipoCulto::class)], ...self::REGRAS]);

        return $this->responder($criar->executar($this->respostas->igreja($dados['igreja']), $this->dados($dados)));
    }

    public function alterar(Request $request, string $culto, AlterarCulto $alterar): JsonResponse
    {
        $dados = $request->validate(['tipo' => ['required', Rule::enum(TipoCulto::class)], ...self::REGRAS]);

        return $this->responder($alterar->executar($culto, $this->dados($dados)));
    }

    /** Cancela o culto: ele sai da agenda, e as escalas dele guardam o histórico. */
    public function excluir(string $culto, CancelarCultoAction $acao): JsonResponse
    {
        $resultado = $acao->executar($culto);

        return $resultado->sucesso() ? new JsonResponse(null, 204) : $this->respostas->recusa($resultado);
    }

    /** @return array{mes: string, igreja?: string|null} */
    private function mesEIgreja(Request $request): array
    {
        /** @var array{mes: string, igreja?: string|null} */
        return $request->validate([
            'mes' => ['required', 'date_format:Y-m'],
            'igreja' => ['sometimes', 'nullable', 'uuid'],
        ]);
    }

    /** @param  array<string, mixed>  $dados */
    private function dados(array $dados): DadosDoCulto
    {
        return new DadosDoCulto(
            titulo: (string) $dados['titulo'],
            tipo: TipoCulto::from((string) $dados['tipo']),
            data: (string) $dados['data'],
            inicio: (string) $dados['inicio'],
            fim: isset($dados['fim']) ? (string) $dados['fim'] : null,
            recado: isset($dados['recado']) ? (string) $dados['recado'] : null,
        );
    }

    private function responder(Resultado $resultado): JsonResponse
    {
        return $resultado->dados instanceof Culto
            ? new JsonResponse(['data' => $this->respostas->cultos([$resultado->dados])[0]], $resultado->status)
            : $this->respostas->recusa($resultado);
    }
}
