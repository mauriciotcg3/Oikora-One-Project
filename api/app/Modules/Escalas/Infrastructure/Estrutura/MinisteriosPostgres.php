<?php

namespace App\Modules\Escalas\Infrastructure\Estrutura;

use App\Modules\Escalas\Application\Estrutura\Ministerios\DadosDoMinisterio;
use App\Modules\Escalas\Application\Estrutura\Ministerios\Ministerio;
use App\Modules\Escalas\Application\Estrutura\Ministerios\Ministerios;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

final class MinisteriosPostgres implements Ministerios
{
    private const COLUNAS = ['id', 'uuid', 'igreja_id', 'ministerio_pai_id', 'nome', 'descricao', 'cor', 'troca_aprovacao', 'usa_repertorio', 'ativo'];

    public function travarEstrutura(int $organizacaoId): void
    {
        DB::select("select pg_advisory_xact_lock(hashtextextended('escalas.estrutura', ?))", [$organizacaoId]);
    }

    public function dasIgrejas(array $igrejaIds): array
    {
        return $this->lista(DB::table('ministerios')->whereIn('igreja_id', $igrejaIds));
    }

    public function porUuid(string $uuid): ?Ministerio
    {
        return $this->um(DB::table('ministerios')->where('uuid', $uuid));
    }

    public function porId(int $id): ?Ministerio
    {
        return $this->um(DB::table('ministerios')->where('id', $id));
    }

    public function subministerios(int $paiId): array
    {
        return $this->lista(DB::table('ministerios')->where('ministerio_pai_id', $paiId));
    }

    public function nomeEmUso(int $igrejaId, string $nome, ?int $excetoId): bool
    {
        return DB::table('ministerios')
            ->where('igreja_id', $igrejaId)
            ->whereRaw('lower(nome) = lower(?)', [$nome])
            ->when($excetoId !== null, static fn (Builder $consulta): Builder => $consulta->where('id', '<>', $excetoId))
            ->exists();
    }

    public function criar(int $organizacaoId, int $igrejaId, ?int $paiId, DadosDoMinisterio $dados): Ministerio
    {
        $uuid = (string) Str::uuid();
        $id = (int) DB::table('ministerios')->insertGetId([
            'uuid' => $uuid,
            'organizacao_id' => $organizacaoId,
            'igreja_id' => $igrejaId,
            ...$this->colunas($paiId, true, $dados),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $this->montar($id, $uuid, $igrejaId, $paiId, true, $dados);
    }

    public function alterar(Ministerio $ministerio, ?int $paiId, bool $ativo, DadosDoMinisterio $dados): Ministerio
    {
        DB::table('ministerios')->where('id', $ministerio->id)->update([...$this->colunas($paiId, $ativo, $dados), 'updated_at' => now()]);

        return $this->montar($ministerio->id, $ministerio->uuid, $ministerio->igrejaId, $paiId, $ativo, $dados);
    }

    public function excluir(int $id): void
    {
        DB::table('ministerios')->where('ministerio_pai_id', $id)->update(['ministerio_pai_id' => null, 'updated_at' => now()]);
        DB::table('ministerios')->where('id', $id)->delete();
    }

    private function um(Builder $consulta): ?Ministerio
    {
        $linha = $consulta->first(self::COLUNAS);

        return $linha === null ? null : $this->lido($linha);
    }

    /** @return list<Ministerio> */
    private function lista(Builder $consulta): array
    {
        return array_values($consulta->orderByRaw('lower(nome)')->orderBy('id')->get(self::COLUNAS)->map($this->lido(...))->all());
    }

    /** @return array<string, bool|int|string|null> */
    private function colunas(?int $paiId, bool $ativo, DadosDoMinisterio $dados): array
    {
        return [
            'ministerio_pai_id' => $paiId,
            'nome' => $dados->nome,
            'descricao' => $dados->descricao,
            'cor' => $dados->cor,
            'troca_aprovacao' => $dados->trocaAprovacao,
            'usa_repertorio' => $dados->usaRepertorio,
            'ativo' => $ativo,
        ];
    }

    private function montar(int $id, string $uuid, int $igrejaId, ?int $paiId, bool $ativo, DadosDoMinisterio $dados): Ministerio
    {
        return new Ministerio($id, $uuid, $igrejaId, $paiId, $dados->nome, $dados->descricao, $dados->cor, $dados->trocaAprovacao, $dados->usaRepertorio, $ativo);
    }

    private function lido(stdClass $linha): Ministerio
    {
        return new Ministerio(
            id: (int) $linha->id,
            uuid: (string) $linha->uuid,
            igrejaId: (int) $linha->igreja_id,
            paiId: $linha->ministerio_pai_id === null ? null : (int) $linha->ministerio_pai_id,
            nome: (string) $linha->nome,
            descricao: $linha->descricao === null ? null : (string) $linha->descricao,
            cor: $linha->cor === null ? null : (string) $linha->cor,
            trocaAprovacao: (bool) $linha->troca_aprovacao,
            usaRepertorio: (bool) $linha->usa_repertorio,
            ativo: (bool) $linha->ativo,
        );
    }
}
