<?php

namespace App\Modules\Escalas\Infrastructure\Estrutura;

use App\Modules\Escalas\Application\Estrutura\Funcoes\DadosDaFuncao;
use App\Modules\Escalas\Application\Estrutura\Funcoes\Funcao;
use App\Modules\Escalas\Application\Estrutura\Funcoes\Funcoes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

final class FuncoesPostgres implements Funcoes
{
    public function doMinisterio(int $ministerioId): array
    {
        return array_values(DB::table('funcoes_ministerio')
            ->where('ministerio_id', $ministerioId)
            ->orderBy('ordem')
            ->orderBy('id')
            ->get(['id', 'uuid', 'nome', 'descricao', 'qtd_padrao', 'icone', 'roteiro', 'chegada_min', 'ativa'])
            ->map(static fn (stdClass $linha): Funcao => new Funcao((int) $linha->id, (string) $linha->uuid, new DadosDaFuncao(
                nome: (string) $linha->nome,
                descricao: $linha->descricao === null ? null : (string) $linha->descricao,
                quantidadePadrao: (int) $linha->qtd_padrao,
                icone: $linha->icone === null ? null : (string) $linha->icone,
                roteiro: $linha->roteiro === null ? null : (string) $linha->roteiro,
                chegadaEmMinutos: $linha->chegada_min === null ? null : (int) $linha->chegada_min,
                ativa: (bool) $linha->ativa,
            )))
            ->all());
    }

    public function criar(int $organizacaoId, int $ministerioId, DadosDaFuncao $dados): Funcao
    {
        $uuid = (string) Str::uuid();
        $id = (int) DB::table('funcoes_ministerio')->insertGetId([
            'uuid' => $uuid,
            'organizacao_id' => $organizacaoId,
            'ministerio_id' => $ministerioId,
            'ordem' => 1 + (int) DB::table('funcoes_ministerio')->where('ministerio_id', $ministerioId)->max('ordem'),
            ...$this->colunas($dados),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return new Funcao($id, $uuid, $dados);
    }

    public function alterar(Funcao $funcao, DadosDaFuncao $dados): Funcao
    {
        DB::table('funcoes_ministerio')->where('id', $funcao->id)->update([...$this->colunas($dados), 'updated_at' => now()]);

        return new Funcao($funcao->id, $funcao->uuid, $dados);
    }

    public function ordenar(array $funcaoIds): void
    {
        DB::update(<<<'SQL'
            update funcoes_ministerio f set ordem = nova.ordem, updated_at = now()
            from unnest(?::bigint[]) with ordinality as nova (id, ordem)
            where f.id = nova.id
        SQL, ['{'.implode(',', $funcaoIds).'}']);
    }

    /** @return array<string, bool|int|string|null> */
    private function colunas(DadosDaFuncao $dados): array
    {
        return [
            'nome' => $dados->nome,
            'descricao' => $dados->descricao,
            'qtd_padrao' => $dados->quantidadePadrao,
            'icone' => $dados->icone,
            'roteiro' => $dados->roteiro,
            'chegada_min' => $dados->chegadaEmMinutos,
            'ativa' => $dados->ativa,
        ];
    }
}
