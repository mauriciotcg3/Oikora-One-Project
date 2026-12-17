<?php

namespace App\Modules\Escalas\Presentation\Estrutura;

use App\Modules\Autorizacao\Contracts\AlcanceAtual;
use App\Modules\Autorizacao\Domain\Permissao;
use App\Modules\Escalas\Application\Estrutura\GestaoDaEstrutura;
use App\Modules\Escalas\Application\Estrutura\Membros\DefinirHabilidades;
use App\Modules\Escalas\Application\Estrutura\Membros\DefinirRegraDeServico;
use App\Modules\Escalas\Application\Estrutura\Membros\Habilidades;
use App\Modules\Escalas\Application\Estrutura\Membros\IncluirMembro;
use App\Modules\Escalas\Application\Estrutura\Membros\Membro;
use App\Modules\Escalas\Application\Estrutura\Membros\Membros;
use App\Modules\Escalas\Application\Estrutura\Membros\RegrasDeServico;
use App\Modules\Escalas\Application\Estrutura\Membros\RemoverMembro;
use App\Modules\Escalas\Application\Estrutura\Ministerios\Ministerio;
use App\Modules\Escalas\Application\Resultado;
use App\Modules\Escalas\Domain\Estrutura\NivelDaHabilidade;
use App\Modules\Escalas\Domain\Estrutura\Periodo;
use App\Modules\Escalas\Domain\Estrutura\RegraDeServico;
use App\Modules\Pessoas\Contracts\ExibicaoDaPessoa;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Membros do ministério, o que sabem e quando servem (OIK-SPEC-0006 T-10). O líder usa as rotas da área do
 * membro; a secretaria, as do painel, com `ministerios.membros.gerir`.
 */
final readonly class MembrosController
{
    use RespondeRecusa;

    public const REGRAS_PESSOA = ['pessoa' => ['required', 'uuid']];

    public function __construct(
        private MinisterioDoLider $lider,
        private GestaoDaEstrutura $gestao,
        private AlcanceAtual $alcance,
        private ExibicaoDaPessoa $pessoas,
        private Membros $membros,
        private Habilidades $habilidades,
        private IncluirMembro $incluir,
        private RemoverMembro $remover,
    ) {}

    /** Membros por nome, com foto, aniversário (`MM-DD`) e o que cada um sabe. */
    public function listar(string $ministerio): JsonResponse
    {
        return $this->lista($this->lider->ministerio($ministerio));
    }

    /** Inclui a Pessoa, mesmo sem conta ou de outra igreja. Repetir devolve quem já é membro. */
    public function incluir(Request $request, string $ministerio): JsonResponse
    {
        $dados = $request->validate(self::REGRAS_PESSOA);

        return $this->responder($this->incluir->executar($this->lider->membro()->organizacaoId, $this->lider->ministerio($ministerio), $dados['pessoa']));
    }

    /** Quem ocupa cargo do ministério só sai depois de deixar o cargo. */
    public function remover(string $ministerio, string $membro): JsonResponse
    {
        return $this->removido($this->remover->executar($this->lider->membro()->organizacaoId, $this->lider->ministerio($ministerio), $membro));
    }

    public function listarNoPainel(string $ministerio): JsonResponse
    {
        $encontrado = $this->doPainel($ministerio);

        return $encontrado instanceof Resultado ? $this->recusa($encontrado) : $this->lista($encontrado);
    }

    public function incluirNoPainel(Request $request, string $ministerio): JsonResponse
    {
        $dados = $request->validate(self::REGRAS_PESSOA);
        $encontrado = $this->doPainel($ministerio);

        return $encontrado instanceof Resultado
            ? $this->recusa($encontrado)
            : $this->responder($this->incluir->executar($this->alcance->ator()->organizacaoId, $encontrado, $dados['pessoa']));
    }

    public function removerNoPainel(string $ministerio, string $membro): JsonResponse
    {
        $encontrado = $this->doPainel($ministerio);

        return $encontrado instanceof Resultado
            ? $this->recusa($encontrado)
            : $this->removido($this->remover->executar($this->alcance->ator()->organizacaoId, $encontrado, $membro));
    }

    /** Troca tudo o que o membro sabe no ministério. Função que não vier deixa de ser dele. */
    public function habilidades(Request $request, string $ministerio, string $membro, DefinirHabilidades $definir): JsonResponse
    {
        $dados = $request->validate([
            'habilidades' => ['present', 'array'],
            'habilidades.*.funcao' => ['required', 'uuid', 'distinct'],
            'habilidades.*.nivel' => ['required', Rule::enum(NivelDaHabilidade::class)],
        ]);
        $niveis = [];
        foreach ($dados['habilidades'] as $habilidade) {
            $niveis[(string) $habilidade['funcao']] = NivelDaHabilidade::from((string) $habilidade['nivel']);
        }

        return $this->responder($definir->executar($this->lider->membro()->organizacaoId, $this->lider->ministerio($ministerio), $membro, $niveis));
    }

    /** Regra de serviço da Pessoa, a mesma em todos os ministérios dela. Lista vazia é "qualquer". */
    public function regras(string $ministerio, string $membro, RegrasDeServico $regras): JsonResponse
    {
        $encontrado = $this->membros->porUuid($this->lider->ministerio($ministerio)->id, $membro);

        return $encontrado === null
            ? $this->recusa(Resultado::falha(404, 'membro_inexistente'))
            : $this->regra($regras->daPessoa($encontrado->pessoaId));
    }

    /** Grava a regra inteira: o que não vier deixa de restringir. `dias_semana`: 0 é domingo. */
    public function definirRegras(Request $request, string $ministerio, string $membro, DefinirRegraDeServico $definir): JsonResponse
    {
        $dados = $request->validate([
            'dias_semana' => ['sometimes', 'array'],
            'dias_semana.*' => ['integer', 'between:0,6'],
            'periodos' => ['sometimes', 'array'],
            'periodos.*' => [Rule::enum(Periodo::class)],
            'max_mes' => ['sometimes', 'nullable', 'integer', 'between:1,31'],
            'um_por_dia' => ['sometimes', 'boolean'],
            'par' => ['sometimes', 'nullable', 'uuid'],
        ]);
        $encontrado = $this->membros->porUuid($this->lider->ministerio($ministerio)->id, $membro);
        if ($encontrado === null) {
            return $this->recusa(Resultado::falha(404, 'membro_inexistente'));
        }

        $resultado = $definir->executar(
            $this->lider->membro()->organizacaoId,
            $encontrado,
            array_values(array_map(intval(...), $dados['dias_semana'] ?? [])),
            array_values(array_map(static fn (string $periodo): Periodo => Periodo::from($periodo), $dados['periodos'] ?? [])),
            isset($dados['max_mes']) ? (int) $dados['max_mes'] : null,
            (bool) ($dados['um_por_dia'] ?? false),
            $dados['par'] ?? null,
        );

        return $resultado->dados instanceof RegraDeServico ? $this->regra($resultado->dados) : $this->recusa($resultado);
    }

    private function doPainel(string $ministerio): Ministerio|Resultado
    {
        return $this->gestao->ministerio($ministerio, Permissao::MinisteriosMembrosGerir);
    }

    private function lista(Ministerio $ministerio): JsonResponse
    {
        return new JsonResponse(['data' => $this->formatar($this->membros->doMinisterio($ministerio->id))]);
    }

    private function responder(Resultado $resultado): JsonResponse
    {
        return $resultado->dados instanceof Membro
            ? new JsonResponse(['data' => $this->formatar([$resultado->dados])[0]], $resultado->status)
            : $this->recusa($resultado);
    }

    private function removido(Resultado $resultado): JsonResponse
    {
        return $resultado->sucesso() ? new JsonResponse(null, 204) : $this->recusa($resultado);
    }

    private function regra(RegraDeServico $regra): JsonResponse
    {
        $par = $regra->parPessoaId === null ? null : ($this->pessoas->de([$regra->parPessoaId])[$regra->parPessoaId] ?? null);

        return new JsonResponse(['data' => [
            'dias_semana' => $regra->diasDaSemana,
            'periodos' => array_map(static fn (Periodo $periodo): string => $periodo->value, $regra->periodos),
            'max_mes' => $regra->maximoNoMes,
            'um_por_dia' => $regra->umPorDia,
            'par' => $par === null ? null : ['uuid' => $par->uuid, 'nome' => $par->nome],
        ]]);
    }

    /**
     * Pessoa na lixeira não aparece.
     *
     * @param  list<Membro>  $membros
     * @return list<array{uuid: string, pessoa: array{uuid: string, nome: string, foto_url: string|null, aniversario: string|null}, habilidades: list<array{funcao: string, nivel: string}>}>
     */
    private function formatar(array $membros): array
    {
        $pessoas = $this->pessoas->de(array_map(static fn (Membro $membro): int => $membro->pessoaId, $membros));
        $habilidades = $this->habilidades->de(array_map(static fn (Membro $membro): int => $membro->id, $membros));
        $formatados = [];
        foreach ($membros as $membro) {
            $pessoa = $pessoas[$membro->pessoaId] ?? null;
            if ($pessoa === null) {
                continue;
            }
            $formatados[] = [
                'uuid' => $membro->uuid,
                'pessoa' => [
                    'uuid' => $pessoa->uuid,
                    'nome' => $pessoa->nome,
                    'foto_url' => $pessoa->fotoUrl,
                    'aniversario' => $pessoa->aniversarioParaEquipe(),
                ],
                'habilidades' => array_map(
                    static fn (array $habilidade): array => ['funcao' => $habilidade['funcao'], 'nivel' => $habilidade['nivel']->value],
                    $habilidades[$membro->id] ?? [],
                ),
            ];
        }
        usort($formatados, static fn (array $a, array $b): int => Str::lower(Str::ascii($a['pessoa']['nome'])) <=> Str::lower(Str::ascii($b['pessoa']['nome'])));

        return $formatados;
    }
}
