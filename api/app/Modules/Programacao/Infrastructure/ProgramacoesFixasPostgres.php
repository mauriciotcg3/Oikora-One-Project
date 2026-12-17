<?php

namespace App\Modules\Programacao\Infrastructure;

use App\Modules\Programacao\Application\ProgramacaoFixa\CultoPrevisto;
use App\Modules\Programacao\Application\ProgramacaoFixa\DadosDaProgramacao;
use App\Modules\Programacao\Application\ProgramacaoFixa\ProgramacaoFixa;
use App\Modules\Programacao\Application\ProgramacaoFixa\ProgramacoesFixas;
use App\Modules\Programacao\Domain\ProgramacaoFixa\Recorrencia;
use App\Modules\Programacao\Domain\TipoCulto;
use DateTimeImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

final class ProgramacoesFixasPostgres implements ProgramacoesFixas
{
    private const COLUNAS = ['id', 'uuid', 'igreja_id', 'titulo', 'tipo', 'dia_semana', 'inicio', 'fim', 'recorrencia', 'dia_geracao', 'ativa'];

    public function dasIgrejas(array $igrejaIds): array
    {
        return $this->lista(DB::table('programacoes_fixas')->whereIn('igreja_id', $igrejaIds));
    }

    public function bloquear(string $uuid): ?ProgramacaoFixa
    {
        $linha = DB::table('programacoes_fixas')->where('uuid', $uuid)->lockForUpdate()->first(self::COLUNAS);

        return $linha === null ? null : $this->lida($linha);
    }

    public function criar(int $organizacaoId, int $igrejaId, DadosDaProgramacao $dados): ProgramacaoFixa
    {
        $uuid = (string) Str::uuid();
        $id = (int) DB::table('programacoes_fixas')->insertGetId([
            'uuid' => $uuid,
            'organizacao_id' => $organizacaoId,
            'igreja_id' => $igrejaId,
            ...$this->colunas($dados),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return new ProgramacaoFixa($id, $uuid, $igrejaId, $dados);
    }

    public function alterar(ProgramacaoFixa $programacao, DadosDaProgramacao $dados): ProgramacaoFixa
    {
        DB::table('programacoes_fixas')->where('id', $programacao->id)->update([...$this->colunas($dados), 'updated_at' => now()]);

        return new ProgramacaoFixa($programacao->id, $programacao->uuid, $programacao->igrejaId, $dados);
    }

    public function aGerar(string $mes, int $diaDeHoje): array
    {
        return $this->lista(DB::table('programacoes_fixas')
            ->where('ativa', true)
            ->where('dia_geracao', '<=', $diaDeHoje)
            ->whereNotExists(static fn (Builder $geracao): Builder => $geracao->from('programacao_geracoes as g')
                ->whereColumn('g.organizacao_id', 'programacoes_fixas.organizacao_id')
                ->whereColumn('g.programacao_id', 'programacoes_fixas.id')
                ->where('g.mes', "{$mes}-01")));
    }

    public function cultosDoMes(array $igrejaIds, string $mes): array
    {
        $primeiro = new DateTimeImmutable("{$mes}-01");

        return array_values(DB::table('cultos')
            ->whereIn('igreja_id', $igrejaIds)
            ->whereBetween('data', [$primeiro->format('Y-m-d'), $primeiro->format('Y-m-t')])
            ->get(['igreja_id', 'titulo', 'data', 'inicio', 'cancelado_em'])
            ->map(static fn (stdClass $culto): array => [
                'igreja_id' => (int) $culto->igreja_id,
                'titulo' => (string) $culto->titulo,
                'data' => (string) $culto->data,
                'inicio' => substr((string) $culto->inicio, 0, 5),
                'cancelado' => $culto->cancelado_em !== null,
            ])
            ->all());
    }

    public function criarCultos(int $organizacaoId, array $previstos): void
    {
        DB::table('cultos')->insert(array_map(static fn (CultoPrevisto $previsto): array => [
            'uuid' => (string) Str::uuid(),
            'organizacao_id' => $organizacaoId,
            'igreja_id' => $previsto->programacao->igrejaId,
            'titulo' => $previsto->programacao->dados->titulo,
            'tipo' => $previsto->programacao->dados->tipo->value,
            'data' => $previsto->data,
            'inicio' => $previsto->programacao->dados->inicio,
            'fim' => $previsto->programacao->dados->fim,
            'programacao_id' => $previsto->programacao->id,
            'created_at' => now(),
            'updated_at' => now(),
        ], $previstos));
    }

    public function marcarGeradas(int $organizacaoId, array $programacoes, string $mes): void
    {
        DB::table('programacao_geracoes')->insertOrIgnore(array_map(static fn (ProgramacaoFixa $programacao): array => [
            'uuid' => (string) Str::uuid(),
            'organizacao_id' => $organizacaoId,
            'programacao_id' => $programacao->id,
            'mes' => "{$mes}-01",
            'executada_em' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ], $programacoes));
    }

    /** @return list<ProgramacaoFixa> */
    private function lista(Builder $consulta): array
    {
        return array_values($consulta->orderBy('dia_semana')->orderBy('inicio')->orderBy('id')->get(self::COLUNAS)->map($this->lida(...))->all());
    }

    /** @return array<string, bool|int|string|null> */
    private function colunas(DadosDaProgramacao $dados): array
    {
        return [
            'titulo' => $dados->titulo,
            'tipo' => $dados->tipo->value,
            'dia_semana' => $dados->diaDaSemana,
            'inicio' => $dados->inicio,
            'fim' => $dados->fim,
            'recorrencia' => $dados->recorrencia->texto(),
            'dia_geracao' => $dados->diaDeGeracao,
            'ativa' => $dados->ativa,
        ];
    }

    private function lida(stdClass $linha): ProgramacaoFixa
    {
        return new ProgramacaoFixa((int) $linha->id, (string) $linha->uuid, (int) $linha->igreja_id, new DadosDaProgramacao(
            titulo: (string) $linha->titulo,
            tipo: TipoCulto::from((string) $linha->tipo),
            diaDaSemana: (int) $linha->dia_semana,
            inicio: substr((string) $linha->inicio, 0, 5),
            fim: $linha->fim === null ? null : substr((string) $linha->fim, 0, 5),
            recorrencia: Recorrencia::doTexto((string) $linha->recorrencia),
            diaDeGeracao: (int) $linha->dia_geracao,
            ativa: (bool) $linha->ativa,
        ));
    }
}
