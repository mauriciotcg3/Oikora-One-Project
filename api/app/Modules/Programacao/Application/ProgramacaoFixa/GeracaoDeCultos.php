<?php

namespace App\Modules\Programacao\Application\ProgramacaoFixa;

use App\Modules\Programacao\Application\DiasBloqueados\DiasBloqueados;
use App\Modules\Programacao\Domain\ProgramacaoFixa\SituacaoDaPrevia;
use DateTimeImmutable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Cultos do mês a partir da programação fixa, igual para a prévia, o "gerar agora" e a rotina mensal:
 * pula dia sem culto (RN-16) e não repete culto de mesma igreja, data, início e título (RN-17), nem o que
 * foi cancelado. Quem chama já conferiu o alcance.
 */
final readonly class GeracaoDeCultos
{
    public function __construct(
        private ProgramacoesFixas $programacoes,
        private DiasBloqueados $bloqueios,
    ) {}

    /**
     * @param  list<ProgramacaoFixa>  $programacoes
     * @param  string  $mes  `AAAA-MM`
     * @param  string  $hoje  `AAAA-MM-DD`: data anterior fica de fora
     * @return list<CultoPrevisto> por data e início
     */
    public function prever(array $programacoes, string $mes, string $hoje): array
    {
        $ativas = array_values(array_filter($programacoes, static fn (ProgramacaoFixa $programacao): bool => $programacao->dados->ativa));
        if ($ativas === []) {
            return [];
        }

        $igrejas = array_values(array_unique(array_map(static fn (ProgramacaoFixa $programacao): int => $programacao->igrejaId, $ativas)));
        $bloqueados = $this->diasBloqueados($igrejas, $mes);
        $ocupados = [];
        foreach ($this->programacoes->cultosDoMes($igrejas, $mes) as $culto) {
            $chave = self::chave($culto['igreja_id'], $culto['data'], $culto['inicio'], $culto['titulo']);
            // Cancelado e refeito à mão: vale o que está na agenda.
            $ocupados[$chave] = $culto['cancelado'] ? ($ocupados[$chave] ?? SituacaoDaPrevia::Cancelado) : SituacaoDaPrevia::Existente;
        }

        $previstos = [];
        foreach ($this->datas($ativas, $mes, $hoje) as [$programacao, $data]) {
            $chave = self::chave($programacao->igrejaId, $data, $programacao->dados->inicio, $programacao->dados->titulo);
            $situacao = isset($bloqueados[$programacao->igrejaId][$data]) ? SituacaoDaPrevia::DiaBloqueado : ($ocupados[$chave] ?? SituacaoDaPrevia::Novo);
            if ($situacao === SituacaoDaPrevia::Novo) {
                $ocupados[$chave] = SituacaoDaPrevia::Existente;
            }
            $previstos[] = new CultoPrevisto($programacao, $data, $situacao);
        }

        return $previstos;
    }

    /**
     * Cria os cultos novos e anota o mês como gerado, para a rotina não voltar a ele.
     *
     * @param  list<ProgramacaoFixa>  $programacoes
     * @param  array<string, list<string>>  $desmarcados  uuid da programação → datas que não devem nascer
     * @return int quantos cultos nasceram
     */
    public function gerar(int $organizacaoId, array $programacoes, string $mes, string $hoje, array $desmarcados = []): int
    {
        $this->bloqueios->travarAgenda($organizacaoId);

        $previstos = $this->prever($programacoes, $mes, $hoje);
        $novos = array_values(array_filter(
            $previstos,
            static fn (CultoPrevisto $previsto): bool => $previsto->situacao === SituacaoDaPrevia::Novo
                && ! in_array($previsto->data, $desmarcados[$previsto->programacao->uuid] ?? [], true),
        ));
        $this->programacoes->criarCultos($organizacaoId, $novos);
        $this->programacoes->marcarGeradas($organizacaoId, array_values(array_filter(
            $programacoes,
            static fn (ProgramacaoFixa $programacao): bool => $programacao->dados->ativa,
        )), $mes);

        Log::info('programacao.cultos_gerados', [
            'entity' => 'organizacao', 'entity_id' => $organizacaoId, 'status' => 'success', 'mes' => $mes,
            'criados' => count($novos), 'pulados' => count($previstos) - count($novos),
        ]);

        return count($novos);
    }

    /**
     * @param  list<ProgramacaoFixa>  $programacoes
     * @return list<array{ProgramacaoFixa, string}>
     */
    private function datas(array $programacoes, string $mes, string $hoje): array
    {
        $datas = [];
        foreach ($programacoes as $programacao) {
            foreach ($programacao->dados->recorrencia->datas($mes, $programacao->dados->diaDaSemana) as $data) {
                if ($data >= $hoje) {
                    $datas[] = [$programacao, $data];
                }
            }
        }
        usort($datas, static fn (array $a, array $b): int => [$a[1], $a[0]->dados->inicio, $a[0]->id] <=> [$b[1], $b[0]->dados->inicio, $b[0]->id]);

        return $datas;
    }

    /**
     * @param  list<int>  $igrejas
     * @return array<int, array<string, true>> igreja → datas sem culto no mês
     */
    private function diasBloqueados(array $igrejas, string $mes): array
    {
        $primeiro = new DateTimeImmutable("{$mes}-01");
        $ultimo = $primeiro->modify('last day of this month');
        $dias = [];

        foreach ($this->bloqueios->noPeriodo($igrejas, $primeiro->format('Y-m-d'), $ultimo->format('Y-m-d')) as $bloqueio) {
            $fim = min(new DateTimeImmutable($bloqueio->fim), $ultimo);
            for ($dia = max(new DateTimeImmutable($bloqueio->inicio), $primeiro); $dia <= $fim; $dia = $dia->modify('+1 day')) {
                foreach ($bloqueio->igrejaId === null ? $igrejas : [$bloqueio->igrejaId] as $igreja) {
                    $dias[$igreja][$dia->format('Y-m-d')] = true;
                }
            }
        }

        return $dias;
    }

    private static function chave(int $igrejaId, string $data, string $inicio, string $titulo): string
    {
        return implode('|', [$igrejaId, $data, $inicio, Str::lower($titulo)]);
    }
}
