<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/** Isolamento de `pedidos_vinculo` (OIK-SPEC-0006 T-05; OIK-ADR-0002; OIK-ADR-0003 §2). */
function inserirPedido(int $organizacaoId, int $contaId, array $dados = []): int
{
    return inserirComoDono('pedidos_vinculo', [
        'organizacao_id' => $organizacaoId, 'igreja_id' => criarIgreja($organizacaoId), 'conta_id' => $contaId,
        'nome' => 'Maria', 'nascimento' => '1990-01-01', 'estado' => 'pendente', ...$dados,
    ]);
}

beforeEach(function (): void {
    $this->orgA = criarOrganizacao('A');
    $this->orgB = criarOrganizacao('B');
    $this->conta = criarConta();
    $this->pedido = inserirPedido($this->orgA, $this->conta);
});

it('mostra o pedido só na organização dele', function (): void {
    $ids = fn (int $org): array => noContexto($org, null, fn (): array => DB::table('pedidos_vinculo')->pluck('id')->all());

    expect($ids($this->orgA))->toBe([$this->pedido])
        ->and($ids($this->orgB))->toBe([]);
});

it('não consulta pedidos sem organização no contexto', function (): void {
    DB::table('pedidos_vinculo')->count();
})->throws(QueryException::class);

it('não grava pedido em outra organização nem com igreja de outra', function (): void {
    $igrejaDeB = criarIgreja($this->orgB);

    expect(fn () => noContexto($this->orgA, null, fn () => DB::table('pedidos_vinculo')->where('id', $this->pedido)->update(['organizacao_id' => $this->orgB])))
        ->toThrow(QueryException::class)
        ->and(fn () => inserirPedido($this->orgA, criarConta(['email' => 'b@exemplo.test', 'celular' => '+5511900000002']), ['igreja_id' => $igrejaDeB]))
        ->toThrow(QueryException::class, 'foreign key');
});

it('só aceita um pedido pendente por conta e organização', function (): void {
    inserirPedido($this->orgA, $this->conta, ['estado' => 'recusado', 'motivo' => 'x', 'decidido_em' => now()]);
    inserirPedido($this->orgB, $this->conta);

    expect(fn () => inserirPedido($this->orgA, $this->conta))->toThrow(QueryException::class, 'unique');
});

it('entrega o contato de quem pediu só à organização do pedido', function (): void {
    $contato = fn (int $org): array => noContexto($org, null, fn (): array => DB::select('select * from identidade_contatos_de_quem_pediu(?)', ['{'.$this->conta.'}']));

    expect($contato($this->orgA))->toHaveCount(1)
        ->and($contato($this->orgB))->toBe([]);

    // Pedido decidido há mais de 7 dias não dá mais acesso ao contato.
    DB::connection('pgsql_dono')->table('pedidos_vinculo')->where('id', $this->pedido)
        ->update(['estado' => 'recusado', 'motivo' => 'x', 'decidido_em' => now()->subDays(8)]);
    expect($contato($this->orgA))->toBe([]);
});
