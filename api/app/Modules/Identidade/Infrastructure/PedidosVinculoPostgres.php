<?php

namespace App\Modules\Identidade\Infrastructure;

use App\Modules\Identidade\Application\Vinculos\ContatosDeQuemPediu;
use App\Modules\Identidade\Application\Vinculos\PedidoDeVinculo;
use App\Modules\Identidade\Application\Vinculos\PedidosVinculo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

final class PedidosVinculoPostgres implements PedidosVinculo
{
    private const COLUNAS = ['id', 'uuid', 'organizacao_id', 'igreja_id', 'conta_id', 'nome', 'nascimento', 'mensagem', 'estado', 'created_at'];

    public function criar(int $organizacaoId, int $igrejaId, int $contaId, string $nome, string $nascimento, ?string $mensagem): ?string
    {
        $uuid = (string) Str::uuid();
        $criado = DB::selectOne(
            "insert into pedidos_vinculo (uuid, organizacao_id, igreja_id, conta_id, nome, nascimento, mensagem, estado, created_at, updated_at)
             values (?, ?, ?, ?, ?, ?, ?, 'pendente', ?, ?)
             on conflict (organizacao_id, conta_id) where estado = 'pendente' do nothing
             returning id",
            [$uuid, $organizacaoId, $igrejaId, $contaId, $nome, $nascimento, $mensagem, now(), now()],
        );

        return $criado === null ? null : $uuid;
    }

    public function daConta(int $contaId): array
    {
        /** @var list<object{uuid: string, igreja_uuid: string, igreja_nome: string, estado: string, motivo: string|null, pedido_em: string, decidido_em: string|null}> $pedidos */
        $pedidos = DB::select('select * from identidade_pedidos_de_vinculo_da_conta(?)', [$contaId]);

        return array_map(static fn (object $pedido): array => [
            'id' => $pedido->uuid,
            'igreja' => ['id' => $pedido->igreja_uuid, 'nome' => $pedido->igreja_nome],
            'estado' => $pedido->estado,
            'motivo' => $pedido->motivo,
            'pedido_em' => $pedido->pedido_em,
            'decidido_em' => $pedido->decidido_em,
        ], $pedidos);
    }

    public function pendentes(array $igrejaIds, int $pagina, int $porPagina): array
    {
        $consulta = DB::table('pedidos_vinculo')->whereIn('igreja_id', $igrejaIds)->where('estado', 'pendente');

        return [
            'total' => (clone $consulta)->count(),
            'itens' => array_values($consulta->orderBy('id')->forPage($pagina, $porPagina)->get(self::COLUNAS)->map($this->lido(...))->all()),
        ];
    }

    public function bloquear(string $uuid): ?PedidoDeVinculo
    {
        $pedido = DB::table('pedidos_vinculo')->where('uuid', $uuid)->lockForUpdate()->first(self::COLUNAS);

        return $pedido === null ? null : $this->lido($pedido);
    }

    public function contatos(array $contaIds): array
    {
        if ($contaIds === []) {
            return [];
        }

        /** @var list<object{conta_id: int|string, email: string|null, celular: string|null, email_verificado: bool, celular_verificado: bool}> $linhas */
        $linhas = DB::select('select * from identidade_contatos_de_quem_pediu(?)', ['{'.implode(',', $contaIds).'}']);

        $contatos = [];
        foreach ($linhas as $linha) {
            $contatos[(int) $linha->conta_id] = new ContatosDeQuemPediu($linha->email, $linha->celular, $linha->email_verificado, $linha->celular_verificado);
        }

        return $contatos;
    }

    public function pessoasComConta(array $pessoaIds): array
    {
        return $pessoaIds === [] ? [] : array_values(DB::table('acessos')
            ->whereIn('pessoa_id', $pessoaIds)
            ->where('estado', 'ativo')
            ->pluck('pessoa_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all());
    }

    public function criarAcesso(int $organizacaoId, int $contaId, int $pessoaId): int
    {
        return (int) DB::table('acessos')->insertGetId([
            'uuid' => (string) Str::uuid(),
            'organizacao_id' => $organizacaoId,
            'conta_id' => $contaId,
            'pessoa_id' => $pessoaId,
            'estado' => 'ativo',
            'origem' => 'pedido_vinculo',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function aprovar(int $id, int $acessoId, int $porAcessoId): void
    {
        $this->decidir($id, $porAcessoId, ['estado' => 'aprovado', 'acesso_id' => $acessoId]);
    }

    public function recusar(int $id, string $motivo, int $porAcessoId): void
    {
        $this->decidir($id, $porAcessoId, ['estado' => 'recusado', 'motivo' => $motivo]);
    }

    /** @param  array<string, int|string>  $dados */
    private function decidir(int $id, int $porAcessoId, array $dados): void
    {
        DB::table('pedidos_vinculo')->where('id', $id)->update([
            ...$dados,
            'decidido_em' => now(),
            'decidido_por_acesso_id' => $porAcessoId,
            'updated_at' => now(),
        ]);
    }

    private function lido(stdClass $linha): PedidoDeVinculo
    {
        return new PedidoDeVinculo(
            id: (int) $linha->id,
            uuid: (string) $linha->uuid,
            organizacaoId: (int) $linha->organizacao_id,
            igrejaId: (int) $linha->igreja_id,
            contaId: (int) $linha->conta_id,
            nome: (string) $linha->nome,
            nascimento: $linha->nascimento === null ? null : (string) $linha->nascimento,
            mensagem: $linha->mensagem === null ? null : (string) $linha->mensagem,
            estado: (string) $linha->estado,
            pedidoEm: (string) $linha->created_at,
        );
    }
}
