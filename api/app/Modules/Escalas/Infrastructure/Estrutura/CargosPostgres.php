<?php

namespace App\Modules\Escalas\Infrastructure\Estrutura;

use App\Modules\Escalas\Application\Estrutura\Cargos\Cargo;
use App\Modules\Escalas\Application\Estrutura\Cargos\Cargos;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

final class CargosPostgres implements Cargos
{
    public function doMinisterio(int $ministerioId): array
    {
        return array_values($this->consulta()->where('c.ministerio_id', $ministerioId)->orderBy('c.id')->get()->map($this->lido(...))->all());
    }

    public function porUuid(string $uuid): ?Cargo
    {
        $linha = $this->consulta()->where('c.uuid', $uuid)->first();

        return $linha === null ? null : $this->lido($linha);
    }

    public function criar(int $organizacaoId, int $ministerioId, string $nome, bool $lideranca): Cargo
    {
        $uuid = (string) Str::uuid();
        $id = (int) DB::table('cargos_ministerio')->insertGetId([
            'uuid' => $uuid,
            'organizacao_id' => $organizacaoId,
            'ministerio_id' => $ministerioId,
            'nome' => $nome,
            'lideranca' => $lideranca,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return new Cargo($id, $uuid, $ministerioId, $nome, $lideranca, null);
    }

    public function alterar(int $id, string $nome, bool $lideranca): void
    {
        DB::table('cargos_ministerio')->where('id', $id)->update(['nome' => $nome, 'lideranca' => $lideranca, 'updated_at' => now()]);
    }

    public function excluir(int $id): void
    {
        DB::table('cargos_ministerio')->where('id', $id)->delete();
    }

    public function ocupar(int $organizacaoId, int $cargoId, int $pessoaId): string
    {
        $uuid = (string) Str::uuid();
        DB::table('ocupacoes_cargo')->insert([
            'uuid' => $uuid,
            'organizacao_id' => $organizacaoId,
            'cargo_id' => $cargoId,
            'pessoa_id' => $pessoaId,
            'desde' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $uuid;
    }

    public function desocupar(int $cargoId): ?string
    {
        $vigente = DB::table('ocupacoes_cargo')->where('cargo_id', $cargoId)->whereNull('ate')->value('uuid');
        if ($vigente === null) {
            return null;
        }
        DB::table('ocupacoes_cargo')->where('uuid', $vigente)->update(['ate' => now(), 'updated_at' => now()]);

        return (string) $vigente;
    }

    public function tornarMembro(int $organizacaoId, int $ministerioId, int $pessoaId): void
    {
        DB::table('membros_ministerio')->insertOrIgnore([
            'uuid' => (string) Str::uuid(),
            'organizacao_id' => $organizacaoId,
            'ministerio_id' => $ministerioId,
            'pessoa_id' => $pessoaId,
            'desde' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function consulta(): Builder
    {
        return DB::table('cargos_ministerio as c')
            ->leftJoin('ocupacoes_cargo as o', static fn (JoinClause $vigente): JoinClause => $vigente
                ->on('o.organizacao_id', '=', 'c.organizacao_id')
                ->on('o.cargo_id', '=', 'c.id')
                ->whereNull('o.ate'))
            ->select(['c.id', 'c.uuid', 'c.ministerio_id', 'c.nome', 'c.lideranca', 'o.pessoa_id']);
    }

    private function lido(stdClass $linha): Cargo
    {
        return new Cargo(
            id: (int) $linha->id,
            uuid: (string) $linha->uuid,
            ministerioId: (int) $linha->ministerio_id,
            nome: (string) $linha->nome,
            lideranca: (bool) $linha->lideranca,
            ocupanteId: $linha->pessoa_id === null ? null : (int) $linha->pessoa_id,
        );
    }
}
