<?php

namespace App\Modules\Escalas\Infrastructure\Estrutura\Membros;

use App\Modules\Escalas\Application\Estrutura\Membros\Habilidades;
use App\Modules\Escalas\Domain\Estrutura\NivelDaHabilidade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class HabilidadesPostgres implements Habilidades
{
    public function de(array $membroIds): array
    {
        $porMembro = array_fill_keys($membroIds, []);
        $linhas = $membroIds === [] ? [] : DB::table('habilidades as h')
            ->join('funcoes_ministerio as f', 'f.id', '=', 'h.funcao_id')
            ->whereIn('h.membro_ministerio_id', $membroIds)
            ->orderBy('f.ordem')
            ->orderBy('f.id')
            ->get(['h.membro_ministerio_id', 'f.uuid', 'h.nivel']);
        foreach ($linhas as $linha) {
            $porMembro[(int) $linha->membro_ministerio_id][] = [
                'funcao' => (string) $linha->uuid,
                'nivel' => NivelDaHabilidade::from((string) $linha->nivel),
            ];
        }

        return $porMembro;
    }

    public function definir(int $organizacaoId, int $membroId, array $niveis): void
    {
        DB::table('habilidades')->where('membro_ministerio_id', $membroId)->whereNotIn('funcao_id', array_keys($niveis))->delete();
        if ($niveis === []) {
            return;
        }

        DB::table('habilidades')->upsert(
            array_map(static fn (int $funcaoId, NivelDaHabilidade $nivel): array => [
                'uuid' => (string) Str::uuid(),
                'organizacao_id' => $organizacaoId,
                'membro_ministerio_id' => $membroId,
                'funcao_id' => $funcaoId,
                'nivel' => $nivel->value,
                'created_at' => now(),
                'updated_at' => now(),
            ], array_keys($niveis), $niveis),
            ['organizacao_id', 'membro_ministerio_id', 'funcao_id'],
            ['nivel', 'updated_at'],
        );
    }
}
