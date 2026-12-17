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
        $pedido = $this->app->make(Request::class);
        $guardado = $pedido->attributes->get(self::CHAVE);
        if (is_array($guardado)) {
            /** @var array<int, string> $guardado */
            return $guardado;
        }

        $liderados = $this->consultar();
        $pedido->attributes->set(self::CHAVE, $liderados);

        return $liderados;
    }

    public function ministeriosQuePodeMontar(): array
    {
        return $this->ministeriosLiderados();
    }

    /** @return array<int, string> */
    private function consultar(): array
    {
        $membro = $this->membros->daSessao();
        if ($membro === null) {
            return [];
        }

        /** @var list<object{id: int|string, uuid: string}> $ministerios */
        $ministerios = DB::select(<<<'SQL'
            select distinct m.id, m.uuid
            from ocupacoes_cargo o
            join cargos_ministerio c on c.organizacao_id = o.organizacao_id and c.id = o.cargo_id and c.lideranca
            join ministerios m on m.organizacao_id = c.organizacao_id and c.ministerio_id in (m.id, m.ministerio_pai_id) and m.ativo
            where o.organizacao_id = ? and o.pessoa_id = ? and o.ate is null
            order by m.id
        SQL, [$membro->organizacaoId, $membro->pessoaId]);

        $liderados = [];
        foreach ($ministerios as $ministerio) {
            $liderados[(int) $ministerio->id] = $ministerio->uuid;
        }

        return $liderados;
    }
}
