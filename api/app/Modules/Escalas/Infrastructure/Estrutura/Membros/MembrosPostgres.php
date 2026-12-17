<?php

namespace App\Modules\Escalas\Infrastructure\Estrutura\Membros;

use App\Modules\Escalas\Application\Estrutura\Membros\Membro;
use App\Modules\Escalas\Application\Estrutura\Membros\Membros;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

final class MembrosPostgres implements Membros
{
    public function doMinisterio(int $ministerioId): array
    {
        return array_values($this->vigentes($ministerioId)->orderBy('id')->get()->map($this->lido(...))->all());
    }

    public function porUuid(int $ministerioId, string $uuid): ?Membro
    {
        $linha = $this->vigentes($ministerioId)->where('uuid', $uuid)->first();

        return $linha === null ? null : $this->lido($linha);
    }

    public function incluir(int $organizacaoId, int $ministerioId, int $pessoaId): ?Membro
    {
        $uuid = (string) Str::uuid();
        $incluidos = DB::table('membros_ministerio')->insertOrIgnore([
            'uuid' => $uuid,
            'organizacao_id' => $organizacaoId,
            'ministerio_id' => $ministerioId,
            'pessoa_id' => $pessoaId,
            'desde' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $incluidos === 0 ? null : $this->porUuid($ministerioId, $uuid);
    }

    public function encerrar(int $id): void
    {
        DB::table('membros_ministerio')->where('id', $id)->update(['ate' => now(), 'updated_at' => now()]);
    }

    public function ocupaCargo(Membro $membro): bool
    {
        return DB::table('ocupacoes_cargo as o')
            ->join('cargos_ministerio as c', 'c.id', '=', 'o.cargo_id')
            ->where('c.ministerio_id', $membro->ministerioId)
            ->where('o.pessoa_id', $membro->pessoaId)
            ->whereNull('o.ate')
            ->exists();
    }

    private function vigentes(int $ministerioId): Builder
    {
        return DB::table('membros_ministerio')
            ->where('ministerio_id', $ministerioId)
            ->whereNull('ate')
            ->select(['id', 'uuid', 'ministerio_id', 'pessoa_id']);
    }

    private function lido(stdClass $linha): Membro
    {
        return new Membro((int) $linha->id, (string) $linha->uuid, (int) $linha->ministerio_id, (int) $linha->pessoa_id);
    }
}
