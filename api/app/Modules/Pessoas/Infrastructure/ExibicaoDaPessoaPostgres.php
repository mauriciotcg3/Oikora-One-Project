<?php

namespace App\Modules\Pessoas\Infrastructure;

use App\Modules\Autorizacao\Contracts\AlcanceAtual;
use App\Modules\Pessoas\Contracts\ExibicaoDaPessoa;
use App\Modules\Pessoas\Contracts\PessoaExibida;
use App\Shared\Arquivos\ArquivosPrivados;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/** Lida como rotina de sistema, como em `ContatosDaPessoaPostgres`: colega de equipe não tem alcance de painel. */
final readonly class ExibicaoDaPessoaPostgres implements ExibicaoDaPessoa
{
    private const MAIORIDADE = 18;

    public function __construct(
        private AlcanceAtual $alcance,
        private ArquivosPrivados $arquivos,
    ) {}

    public function porUuid(string $pessoaUuid): ?PessoaExibida
    {
        return array_values($this->buscar(static fn (Builder $consulta): Builder => $consulta->where('uuid', $pessoaUuid)))[0] ?? null;
    }

    public function de(array $pessoaIds): array
    {
        return $pessoaIds === [] ? [] : $this->buscar(static fn (Builder $consulta): Builder => $consulta->whereKey($pessoaIds));
    }

    /**
     * @param  Closure(Builder<Pessoa>): Builder<Pessoa>  $filtro
     * @return array<int, PessoaExibida>
     */
    private function buscar(Closure $filtro): array
    {
        $pessoas = $this->alcance->comoSistema(
            (int) DB::scalar('select app_organizacao_atual()'),
            static fn () => $filtro(Pessoa::query())->whereNull('excluida_em')->get(['id', 'uuid', 'nome', 'foto_path', 'nascimento']),
        );

        $exibidas = [];
        foreach ($pessoas as $pessoa) {
            $foto = $pessoa->getAttribute('foto_path');
            $nascimento = $pessoa->nascimento;
            $exibidas[(int) $pessoa->getKey()] = new PessoaExibida(
                id: (int) $pessoa->getKey(),
                uuid: $pessoa->uuid,
                nome: $pessoa->nome,
                fotoUrl: is_string($foto) && $foto !== '' ? $this->arquivos->urlSemConferir($foto) : null,
                aniversario: $nascimento?->format('m-d'),
                menorDeIdade: $nascimento !== null && $nascimento->addYears(self::MAIORIDADE)->isFuture(),
                // A ficha ainda não guarda a autorização do responsável: até guardar, a resposta é não.
                responsavelAutorizou: false,
            );
        }

        return $exibidas;
    }
}
