<?php

namespace App\Modules\Programacao\Infrastructure;

use App\Modules\Programacao\Application\DiasBloqueados\Bloqueio;
use App\Modules\Programacao\Application\DiasBloqueados\DiasBloqueados;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

final class DiasBloqueadosPostgres implements DiasBloqueados
{
    private const COLUNAS = ['id', 'uuid', 'igreja_id', 'inicio', 'fim', 'motivo'];

    public function travarAgenda(int $organizacaoId): void
    {
        DB::select("select pg_advisory_xact_lock(hashtextextended('programacao.agenda', ?))", [$organizacaoId]);
    }

    public function bloqueado(int $igrejaId, string $data): bool
    {
        return $this->queValemPara([$igrejaId])->where('inicio', '<=', $data)->where('fim', '>=', $data)->exists();
    }

    public function criar(int $organizacaoId, ?int $igrejaId, string $inicio, string $fim, string $motivo): Bloqueio
    {
        $uuid = (string) Str::uuid();
        $id = (int) DB::table('dias_bloqueados')->insertGetId([
            'uuid' => $uuid,
            'organizacao_id' => $organizacaoId,
            'igreja_id' => $igrejaId,
            'inicio' => $inicio,
            'fim' => $fim,
            'motivo' => $motivo,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return new Bloqueio($id, $uuid, $igrejaId, $inicio, $fim, $motivo);
    }

    public function porUuid(string $uuid): ?Bloqueio
    {
        $linha = DB::table('dias_bloqueados')->where('uuid', $uuid)->lockForUpdate()->first(self::COLUNAS);

        return $linha === null ? null : $this->lido($linha);
    }

    public function excluir(int $id): void
    {
        DB::table('dias_bloqueados')->where('id', $id)->delete();
    }

    public function noPeriodo(array $igrejaIds, string $de, ?string $ate): array
    {
        return array_values($this->queValemPara($igrejaIds)
            ->where('fim', '>=', $de)
            ->when($ate !== null, static fn (Builder $consulta): Builder => $consulta->where('inicio', '<=', $ate))
            ->orderBy('inicio')
            ->orderBy('id')
            ->get(self::COLUNAS)
            ->map($this->lido(...))
            ->all());
    }

    /** @param  list<int>  $igrejaIds */
    private function queValemPara(array $igrejaIds): Builder
    {
        return DB::table('dias_bloqueados')
            ->where(static fn (Builder $igreja): Builder => $igreja->whereIn('igreja_id', $igrejaIds)->orWhereNull('igreja_id'));
    }

    private function lido(stdClass $linha): Bloqueio
    {
        return new Bloqueio(
            (int) $linha->id,
            (string) $linha->uuid,
            $linha->igreja_id === null ? null : (int) $linha->igreja_id,
            (string) $linha->inicio,
            (string) $linha->fim,
            (string) $linha->motivo,
        );
    }
}
