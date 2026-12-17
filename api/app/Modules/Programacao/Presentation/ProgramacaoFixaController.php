<?php

namespace App\Modules\Programacao\Presentation;

use App\Modules\Autorizacao\Contracts\AlcanceAtual;
use App\Modules\Organizacao\Contracts\CatalogoIgrejas;
use App\Modules\Organizacao\Contracts\ConsultaOrganizacoes;
use App\Modules\Programacao\Application\ProgramacaoFixa\AlterarProgramacao;
use App\Modules\Programacao\Application\ProgramacaoFixa\CriarProgramacao;
use App\Modules\Programacao\Application\ProgramacaoFixa\CultoPrevisto;
use App\Modules\Programacao\Application\ProgramacaoFixa\DadosDaProgramacao;
use App\Modules\Programacao\Application\ProgramacaoFixa\GeracaoDeCultos;
use App\Modules\Programacao\Application\ProgramacaoFixa\ProgramacaoFixa;
use App\Modules\Programacao\Application\ProgramacaoFixa\ProgramacoesFixas;
use App\Modules\Programacao\Application\Resultado;
use App\Modules\Programacao\Domain\ProgramacaoFixa\Recorrencia;
use App\Modules\Programacao\Domain\TipoCulto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Programação fixa no painel: cadastro, prévia do mês e "criar cultos agora" (OIK-SPEC-0006 T-08; RN-17). */
final readonly class ProgramacaoFixaController
{
    public const REGRAS = [
        'titulo' => ['required', 'string', 'min:2', 'max:120'],
        'dia_semana' => ['required', 'integer', 'between:0,6'],
        'inicio' => ['required', 'date_format:H:i'],
        'fim' => ['sometimes', 'nullable', 'date_format:H:i', 'after:inicio'],
        'semanas' => ['present', 'array'],
        'semanas.*' => ['string', 'distinct', 'in:1,2,3,4,5,'.Recorrencia::ULTIMA],
        'dia_geracao' => ['sometimes', 'integer', 'between:1,'.DadosDaProgramacao::ULTIMO_DIA_DE_GERACAO],
        'ativa' => ['sometimes', 'boolean'],
    ];

    public function __construct(
        private Respostas $respostas,
        private CatalogoIgrejas $igrejas,
        private ProgramacoesFixas $programacoes,
        private GeracaoDeCultos $geracao,
        private AlcanceAtual $alcance,
        private ConsultaOrganizacoes $organizacoes,
    ) {}

    /** Programações ativas e inativas, das igrejas em que a pessoa gere a programação. */
    public function listar(Request $request): JsonResponse
    {
        $dados = $request->validate(['igreja' => ['sometimes', 'nullable', 'uuid']]);
        $igrejas = $this->respostas->igrejasVisiveis($dados['igreja'] ?? null);

        return $igrejas === null
            ? $this->respostas->negado()
            : new JsonResponse(['data' => $this->formatar($this->programacoes->dasIgrejas($igrejas))]);
    }

    /** `semanas` vazia é toda semana; senão, as do mês (`1` a `5` e `ultima`). `dia_semana`: 0 é domingo. */
    public function criar(Request $request, CriarProgramacao $criar): JsonResponse
    {
        $dados = $request->validate(['igreja' => ['required', 'uuid'], 'tipo' => ['required', Rule::enum(TipoCulto::class)], ...self::REGRAS]);

        return $this->responder($criar->executar($this->respostas->igreja($dados['igreja']), $this->dados($dados)));
    }

    /** Grava a programação inteira. Vale para as próximas gerações: culto já criado não muda. */
    public function alterar(Request $request, string $programacao, AlterarProgramacao $alterar): JsonResponse
    {
        $dados = $request->validate(['tipo' => ['required', Rule::enum(TipoCulto::class)], ...self::REGRAS]);

        return $this->responder($alterar->executar($programacao, $this->dados($dados)));
    }

    /** O que a geração do mês faria, sem gravar. Só `novo` vira culto; os outros seriam pulados. */
    public function previa(Request $request): JsonResponse
    {
        $dados = $request->validate(['mes' => ['required', 'date_format:Y-m'], 'igreja' => ['sometimes', 'nullable', 'uuid']]);
        $igrejas = $this->respostas->igrejasVisiveis($dados['igreja'] ?? null);
        if ($igrejas === null) {
            return $this->respostas->negado();
        }

        $previstos = $this->geracao->prever($this->programacoes->dasIgrejas($igrejas), $dados['mes'], $this->hoje($dados['mes']));
        $resumo = $this->igrejas->resumo($igrejas);

        return new JsonResponse(['data' => array_map(static fn (CultoPrevisto $previsto): array => [
            'programacao' => $previsto->programacao->uuid,
            'igreja' => $resumo[$previsto->programacao->igrejaId] ?? null,
            'titulo' => $previsto->programacao->dados->titulo,
            'data' => $previsto->data,
            'inicio' => $previsto->programacao->dados->inicio,
            'fim' => $previsto->programacao->dados->fim,
            'situacao' => $previsto->situacao->value,
        ], $previstos)]);
    }

    /** Cria agora os cultos do mês, menos as datas de `desmarcados`. Repetir não duplica. */
    public function gerar(Request $request): JsonResponse
    {
        $dados = $request->validate([
            'mes' => ['required', 'date_format:Y-m'],
            'igreja' => ['sometimes', 'nullable', 'uuid'],
            'desmarcados' => ['sometimes', 'array', 'max:500'],
            'desmarcados.*.programacao' => ['required', 'uuid'],
            'desmarcados.*.data' => ['required', 'date_format:Y-m-d'],
        ]);
        $igrejas = $this->respostas->igrejasVisiveis($dados['igreja'] ?? null);
        if ($igrejas === null) {
            return $this->respostas->negado();
        }

        $desmarcados = [];
        foreach ($dados['desmarcados'] ?? [] as $desmarcado) {
            $desmarcados[(string) $desmarcado['programacao']][] = (string) $desmarcado['data'];
        }

        $criados = $this->geracao->gerar(
            $this->alcance->ator()->organizacaoId,
            $this->programacoes->dasIgrejas($igrejas),
            $dados['mes'],
            $this->hoje($dados['mes']),
            $desmarcados,
        );

        return new JsonResponse(['data' => ['criados' => $criados]]);
    }

    /** Hoje no fuso da organização (RN-23), recusando mês que já passou. */
    private function hoje(string $mes): string
    {
        $hoje = now($this->organizacoes->perfilDeEnvio($this->alcance->ator()->organizacaoId)->fuso);

        return $mes < $hoje->format('Y-m') ? throw ValidationException::withMessages(['mes' => 'mes_passado']) : $hoje->toDateString();
    }

    /** @param  array<string, mixed>  $dados */
    private function dados(array $dados): DadosDaProgramacao
    {
        /** @var list<string> $semanas */
        $semanas = $dados['semanas'];

        return new DadosDaProgramacao(
            titulo: (string) $dados['titulo'],
            tipo: TipoCulto::from((string) $dados['tipo']),
            diaDaSemana: (int) $dados['dia_semana'],
            inicio: (string) $dados['inicio'],
            fim: isset($dados['fim']) ? (string) $dados['fim'] : null,
            recorrencia: Recorrencia::de($semanas),
            diaDeGeracao: (int) ($dados['dia_geracao'] ?? 1),
            ativa: (bool) ($dados['ativa'] ?? true),
        );
    }

    private function responder(Resultado $resultado): JsonResponse
    {
        return $resultado->dados instanceof ProgramacaoFixa
            ? new JsonResponse(['data' => $this->formatar([$resultado->dados])[0]], $resultado->status)
            : $this->respostas->recusa($resultado);
    }

    /**
     * @param  list<ProgramacaoFixa>  $programacoes
     * @return list<array{uuid: string, igreja: array{uuid: string, nome: string}|null, titulo: string, tipo: string, dia_semana: int, inicio: string, fim: string|null, semanas: list<string>, dia_geracao: int, ativa: bool}>
     */
    private function formatar(array $programacoes): array
    {
        $igrejas = $this->igrejas->resumo(array_values(array_unique(array_map(static fn (ProgramacaoFixa $programacao): int => $programacao->igrejaId, $programacoes))));

        return array_map(static fn (ProgramacaoFixa $programacao): array => [
            'uuid' => $programacao->uuid,
            'igreja' => $igrejas[$programacao->igrejaId] ?? null,
            'titulo' => $programacao->dados->titulo,
            'tipo' => $programacao->dados->tipo->value,
            'dia_semana' => $programacao->dados->diaDaSemana,
            'inicio' => $programacao->dados->inicio,
            'fim' => $programacao->dados->fim,
            'semanas' => $programacao->dados->recorrencia->semanas,
            'dia_geracao' => $programacao->dados->diaDeGeracao,
            'ativa' => $programacao->dados->ativa,
        ], $programacoes);
    }
}
