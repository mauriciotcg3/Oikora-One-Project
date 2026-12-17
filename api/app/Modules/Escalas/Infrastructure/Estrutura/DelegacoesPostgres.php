<?php

namespace App\Modules\Escalas\Infrastructure\Estrutura;

use App\Modules\Escalas\Application\Estrutura\Delegacoes\Delegacao;
use App\Modules\Escalas\Application\Estrutura\Delegacoes\Delegacoes;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

final class DelegacoesPostgres implements Delegacoes
{
    public function doMinisterio(int $ministerioId): array
    {
        return $this->vigentes(static fn (Builder $consulta): Builder => $consulta->where('ministerio_id', $ministerioId));
    }

    public function daPessoa(int $pessoaId, int $ministerioId): array
    {
        return $this->vigentes(static fn (Builder $consulta): Builder => $consulta
            ->where('pessoa_id', $pessoaId)
            ->whereIn('ministerio_id', DB::table('ministerios')->select('id')->where('id', $ministerioId)->orWhere('ministerio_pai_id', $ministerioId)));
    }

    public function podeReceber(int $ministerioId, int $pessoaId): bool
    {
        return DB::table('ministerios as m')
            ->join('membros_ministerio as mm', 'mm.organizacao_id', '=', 'm.organizacao_id')
            ->where('m.id', $ministerioId)
            ->whereRaw('mm.ministerio_id in (m.id, m.ministerio_pai_id)')
            ->where('mm.pessoa_id', $pessoaId)
            ->whereNull('mm.ate')
            ->exists();
    }

    public function conceder(int $organizacaoId, int $ministerioId, int $pessoaId, int $concedidaPorId): Delegacao
    {
        $uuid = (string) Str::uuid();
        $agora = CarbonImmutable::now();
        $id = (int) DB::table('delegacoes_escala')->insertGetId([
            'uuid' => $uuid,
            'organizacao_id' => $organizacaoId,
            'ministerio_id' => $ministerioId,
            'pessoa_id' => $pessoaId,
            'concedida_por_id' => $concedidaPorId,
            'concedida_em' => $agora,
            'created_at' => $agora,
            'updated_at' => $agora,
        ]);

        return new Delegacao($id, $uuid, $ministerioId, $pessoaId, $agora);
    }

    public function retirar(int $id): void
    {
        DB::table('delegacoes_escala')->where('id', $id)->whereNull('retirada_em')->update(['retirada_em' => now(), 'updated_at' => now()]);
    }

    /**
     * @param  callable(Builder): Builder  $filtro
     * @return list<Delegacao>
     */
    private function vigentes(callable $filtro): array
    {
        return array_values($filtro(DB::table('delegacoes_escala')->whereNull('retirada_em'))
            ->orderBy('id')
            ->get(['id', 'uuid', 'ministerio_id', 'pessoa_id', 'concedida_em'])
            ->map(static fn (stdClass $linha): Delegacao => new Delegacao(
                id: (int) $linha->id,
                uuid: (string) $linha->uuid,
                ministerioId: (int) $linha->ministerio_id,
                pessoaId: (int) $linha->pessoa_id,
                concedidaEm: CarbonImmutable::parse((string) $linha->concedida_em),
            ))
            ->all());
    }
}
