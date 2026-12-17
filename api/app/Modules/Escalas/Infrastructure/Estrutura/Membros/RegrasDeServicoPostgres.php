<?php

namespace App\Modules\Escalas\Infrastructure\Estrutura\Membros;

use App\Modules\Escalas\Application\Estrutura\Membros\RegrasDeServico;
use App\Modules\Escalas\Domain\Estrutura\Periodo;
use App\Modules\Escalas\Domain\Estrutura\RegraDeServico;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class RegrasDeServicoPostgres implements RegrasDeServico
{
    public function daPessoa(int $pessoaId): RegraDeServico
    {
        $linha = DB::table('regras_servico')->where('pessoa_id', $pessoaId)
            ->first(['dias_semana', 'periodos', 'max_mes', 'um_por_dia', 'par_pessoa_id']);

        return $linha === null ? new RegraDeServico : new RegraDeServico(
            diasDaSemana: array_map(intval(...), $this->lista((string) $linha->dias_semana)),
            periodos: array_map(Periodo::from(...), $this->lista((string) $linha->periodos)),
            maximoNoMes: $linha->max_mes === null ? null : (int) $linha->max_mes,
            umPorDia: (bool) $linha->um_por_dia,
            parPessoaId: $linha->par_pessoa_id === null ? null : (int) $linha->par_pessoa_id,
        );
    }

    public function gravar(int $organizacaoId, int $pessoaId, RegraDeServico $regra): void
    {
        DB::table('regras_servico')->upsert([
            'uuid' => (string) Str::uuid(),
            'organizacao_id' => $organizacaoId,
            'pessoa_id' => $pessoaId,
            'dias_semana' => '{'.implode(',', $regra->diasDaSemana).'}',
            'periodos' => '{'.implode(',', array_map(static fn (Periodo $periodo): string => $periodo->value, $regra->periodos)).'}',
            'max_mes' => $regra->maximoNoMes,
            'um_por_dia' => $regra->umPorDia,
            'par_pessoa_id' => $regra->parPessoaId,
            'created_at' => now(),
            'updated_at' => now(),
        ], ['organizacao_id', 'pessoa_id'], ['dias_semana', 'periodos', 'max_mes', 'um_por_dia', 'par_pessoa_id', 'updated_at']);
    }

    /** @return list<string> itens de um array do Postgres sem aspas nem vírgula nos valores */
    private function lista(string $array): array
    {
        $itens = trim($array, '{}');

        return $itens === '' ? [] : explode(',', $itens);
    }
}
