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

    /** Semelhança mínima do nome (pg_trgm): aceita nome do meio faltando e erro de digitação. */
    private const NOME_PARECIDO = 'similarity(nome_busca, ?) >= 0.5';

    private const MESMO_EMAIL = "exists (select 1 from pessoa_contatos c where c.organizacao_id = pessoas.organizacao_id and c.pessoa_id = pessoas.id and c.tipo = 'email' and lower(c.valor) = ?)";

    private const MESMO_CELULAR = "exists (select 1 from pessoa_contatos c where c.organizacao_id = pessoas.organizacao_id and c.pessoa_id = pessoas.id and c.tipo in ('celular', 'telefone') and c.valor = ?)";

    public function __construct(private AlcanceAtual $alcance) {}

    public function sugerir(int $igrejaId, string $nome, ?string $email, ?string $celular): array
    {
        $criterios = ['nome' => [self::NOME_PARECIDO, Str::lower(Str::ascii(Contato::nome($nome)))]];
        if ($email !== null) {
            $criterios['email'] = [self::MESMO_EMAIL, Contato::email($email)];
        }
        if ($celular !== null) {
            $criterios['celular'] = [self::MESMO_CELULAR, $celular];
        }

        return $this->comoSistema(function () use ($igrejaId, $criterios): array {
            $consulta = $this->ativas($igrejaId)->select(['id', 'uuid', 'nome']);
            foreach ($criterios as $motivo => [$sql, $valor]) {
                $consulta->selectRaw("({$sql}) as motivo_{$motivo}", [$valor]);
            }
            $consulta->where(function (Builder $filtro) use ($criterios): void {
                foreach ($criterios as [$sql, $valor]) {
                    $filtro->orWhereRaw($sql, [$valor]);
                }
            });

            return array_values($consulta->orderBy('nome')->orderBy('id')->limit(self::LIMITE)->get()->map(static fn (Pessoa $pessoa): array => [
                'id' => (int) $pessoa->getKey(),
                'uuid' => $pessoa->uuid,
                'nome' => $pessoa->nome,
                'motivos' => array_values(array_filter(
                    array_keys($criterios),
                    static fn (string $motivo): bool => (bool) $pessoa->getAttribute("motivo_{$motivo}"),
                )),
            ])->all());
        });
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
