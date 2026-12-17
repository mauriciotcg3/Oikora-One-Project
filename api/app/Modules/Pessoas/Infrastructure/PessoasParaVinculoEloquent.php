<?php

namespace App\Modules\Pessoas\Infrastructure;

use App\Modules\Autorizacao\Contracts\AlcanceAtual;
use App\Modules\Pessoas\Contracts\PessoasParaVinculo;
use App\Modules\Pessoas\Domain\Contato;
use App\Modules\Pessoas\Domain\Vinculo;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class PessoasParaVinculoEloquent implements PessoasParaVinculo
{
    private const LIMITE = 5;

    /** Os pedidos da página, como linhas da consulta. */
    private const PEDIDOS = 'jsonb_to_recordset(?::jsonb) as pedido(id bigint, igreja_id bigint, nome text, email text, celular text)';

    /** Motivo → critério. Nome: semelhança mínima (pg_trgm) que aceita nome do meio faltando e erro de digitação. */
    private const CRITERIOS = [
        'nome' => 'similarity(pessoas.nome_busca, pedido.nome) >= 0.5',
        'email' => "exists (select 1 from pessoa_contatos c where c.organizacao_id = pessoas.organizacao_id and c.pessoa_id = pessoas.id and c.tipo = 'email' and lower(c.valor) = pedido.email)",
        'celular' => "exists (select 1 from pessoa_contatos c where c.organizacao_id = pessoas.organizacao_id and c.pessoa_id = pessoas.id and c.tipo in ('celular', 'telefone') and c.valor = pedido.celular)",
    ];

    public function __construct(private AlcanceAtual $alcance) {}

    public function sugerir(array $pedidos): array
    {
        if ($pedidos === []) {
            return [];
        }

        $linhas = [];
        foreach ($pedidos as $id => $pedido) {
            $linhas[] = [
                'id' => $id,
                'igreja_id' => $pedido['igreja_id'],
                'nome' => Str::lower(Str::ascii(Contato::nome($pedido['nome']))),
                'email' => $pedido['email'] === null ? null : Contato::email($pedido['email']),
                'celular' => $pedido['celular'],
            ];
        }

        $parecidas = $this->comoSistema(function () use ($linhas): array {
            $pessoas = Pessoa::query()
                ->select(['pessoas.id', 'pessoas.uuid', 'pessoas.nome'])
                ->whereColumn('pessoas.igreja_id', 'pedido.igreja_id')
                ->whereNull('pessoas.excluida_em')
                ->where(function (Builder $filtro): void {
                    foreach (self::CRITERIOS as $sql) {
                        $filtro->orWhereRaw($sql);
                    }
                })
                ->orderBy('pessoas.nome')->orderBy('pessoas.id')
                ->limit(self::LIMITE);
            foreach (self::CRITERIOS as $motivo => $sql) {
                $pessoas->selectRaw("({$sql}) as motivo_{$motivo}");
            }

            return DB::query()
                ->fromRaw(self::PEDIDOS, [json_encode($linhas, JSON_THROW_ON_ERROR)])
                ->joinLateral($pessoas, 'pessoa')
                ->orderBy('pedido.id')->orderBy('pessoa.nome')->orderBy('pessoa.id')
                ->get(['pedido.id as pedido_id', 'pessoa.*'])
                ->all();
        });

        $sugestoes = array_fill_keys(array_keys($pedidos), []);
        foreach ($parecidas as $pessoa) {
            $sugestoes[(int) $pessoa->pedido_id][] = [
                'id' => (int) $pessoa->id,
                'uuid' => (string) $pessoa->uuid,
                'nome' => (string) $pessoa->nome,
                'motivos' => array_values(array_filter(
                    array_keys(self::CRITERIOS),
                    static fn (string $motivo): bool => (bool) $pessoa->{"motivo_{$motivo}"},
                )),
            ];
        }

        return $sugestoes;
    }

    public function daIgreja(int $igrejaId, string $pessoaUuid): ?int
    {
        $id = $this->comoSistema(fn (): mixed => $this->ativas($igrejaId)->where('uuid', $pessoaUuid)->value('id'));

        return $id === null ? null : (int) $id;
    }

    public function criar(int $organizacaoId, int $igrejaId, string $nome, ?string $nascimento, ?string $email, ?string $celular, int $autorAcessoId): array
    {
        return $this->alcance->comoSistema($organizacaoId, function () use ($organizacaoId, $igrejaId, $nome, $nascimento, $email, $celular, $autorAcessoId): array {
            $pessoa = Pessoa::query()->create([
                'uuid' => (string) Str::uuid(),
                'organizacao_id' => $organizacaoId,
                'igreja_id' => $igrejaId,
                'nome' => Contato::nome($nome),
                'nascimento' => $nascimento,
                'vinculo' => Vinculo::Visitante->value,
                'entrada_em' => now()->toDateString(),
            ]);

            foreach (array_filter(['email' => $email, 'celular' => $celular]) as $tipo => $valor) {
                PessoaContato::query()->create([
                    'uuid' => (string) Str::uuid(),
                    'organizacao_id' => $organizacaoId,
                    'pessoa_id' => $pessoa->getKey(),
                    'tipo' => $tipo,
                    'valor' => $valor,
                    'principal' => true,
                ]);
            }

            DB::table('eventos_linha_do_tempo')->insert([
                'uuid' => (string) Str::uuid(),
                'organizacao_id' => $organizacaoId,
                'pessoa_id' => $pessoa->getKey(),
                'tipo' => 'entrada',
                'ocorrido_em' => now(),
                'autor_acesso_id' => $autorAcessoId,
                'origem' => 'pedido_vinculo',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return ['id' => (int) $pessoa->getKey(), 'uuid' => $pessoa->uuid];
        });
    }

    /** @return Builder<Pessoa> */
    private function ativas(int $igrejaId): Builder
    {
        return Pessoa::query()->where('igreja_id', $igrejaId)->whereNull('excluida_em');
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $acao
     * @return T
     */
    private function comoSistema(Closure $acao): mixed
    {
        return $this->alcance->comoSistema((int) DB::scalar('select app_organizacao_atual()'), $acao);
    }
}
