<?php

namespace App\Modules\Escalas\Infrastructure\Estrutura;

use App\Modules\Escalas\Contracts\LiderancaDeMinisterio;
use App\Modules\Identidade\Contracts\AcessoDeMembro;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Uma consulta por pedido, guardada no próprio `Request`: nada sobrevive para o pedido seguinte. */
final readonly class LiderancaDeMinisterioPostgres implements LiderancaDeMinisterio
{
    private const CHAVE = 'escalas.lideranca';

    public function __construct(
        private Application $app,
        private AcessoDeMembro $membros,
    ) {}

    public function lidera(int $ministerioId): bool
    {
        return isset($this->ministeriosLiderados()[$ministerioId]);
    }

    public function podeMontar(int $ministerioId): bool
    {
        return isset($this->ministeriosQuePodeMontar()[$ministerioId]);
    }

    public function ministeriosLiderados(): array
    {
        return $this->doPedido()['lidera'];
    }

    public function ministeriosQuePodeMontar(): array
    {
        return $this->doPedido()['monta'];
    }

    /** @return array{lidera: array<int, string>, monta: array<int, string>} */
    private function doPedido(): array
    {
        $pedido = $this->app->make(Request::class);
        $guardado = $pedido->attributes->get(self::CHAVE);
        if (is_array($guardado)) {
            /** @var array{lidera: array<int, string>, monta: array<int, string>} $guardado */
            return $guardado;
        }

        $alcance = $this->consultar();
        $pedido->attributes->set(self::CHAVE, $alcance);

        return $alcance;
    }

    /**
     * Liderar vale para o ministério do cargo e os sub-ministérios; a delegação, só para o ministério dela e
     * enquanto a Pessoa for membro dele ou do pai (RN-03, RN-05).
     *
     * @return array{lidera: array<int, string>, monta: array<int, string>}
     */
    private function consultar(): array
    {
        $alcance = ['lidera' => [], 'monta' => []];
        $membro = $this->membros->daSessao();
        if ($membro === null) {
            return $alcance;
        }

        /** @var list<object{id: int|string, uuid: string, lidera: bool}> $ministerios */
        $ministerios = DB::select(<<<'SQL'
            select id, uuid, bool_or(lidera) as lidera
            from (
                select m.id, m.uuid, true as lidera
                from ocupacoes_cargo o
                join cargos_ministerio c on c.organizacao_id = o.organizacao_id and c.id = o.cargo_id and c.lideranca
                join ministerios m on m.organizacao_id = c.organizacao_id and c.ministerio_id in (m.id, m.ministerio_pai_id) and m.ativo
                where o.organizacao_id = :organizacao and o.pessoa_id = :pessoa and o.ate is null
                union all
                select m.id, m.uuid, false
                from delegacoes_escala d
                join ministerios m on m.organizacao_id = d.organizacao_id and m.id = d.ministerio_id and m.ativo
                where d.organizacao_id = :organizacao_delegacao and d.pessoa_id = :delegado and d.retirada_em is null
                    and exists (
                        select 1 from membros_ministerio mm
                        where mm.organizacao_id = d.organizacao_id and mm.pessoa_id = d.pessoa_id and mm.ate is null
                            and mm.ministerio_id in (m.id, m.ministerio_pai_id)
                    )
            ) alcance
            group by id, uuid
            order by id
        SQL, [
            'organizacao' => $membro->organizacaoId,
            'pessoa' => $membro->pessoaId,
            'organizacao_delegacao' => $membro->organizacaoId,
            'delegado' => $membro->pessoaId,
        ]);

        foreach ($ministerios as $ministerio) {
            $alcance['monta'][(int) $ministerio->id] = $ministerio->uuid;
            if ($ministerio->lidera) {
                $alcance['lidera'][(int) $ministerio->id] = $ministerio->uuid;
            }
        }

        return $alcance;
    }
}
