<?php

namespace App\Modules\Identidade\Application\Vinculos;

use App\Modules\Autorizacao\Contracts\AlcanceAtual;
use App\Modules\Autorizacao\Domain\Permissao;
use App\Modules\Organizacao\Contracts\CatalogoIgrejas;
use App\Modules\Pessoas\Contracts\PessoasParaVinculo;
use Illuminate\Support\Facades\Log;

/**
 * `GET /painel/pedidos-vinculo`: pendentes das igrejas em que a secretaria decide, com as Pessoas parecidas.
 * A sugestão só ajuda a procurar; nada é ligado sozinho (BR-002).
 */
final readonly class ListarPedidosVinculo
{
    public function __construct(
        private AlcanceAtual $alcance,
        private PedidosVinculo $pedidos,
        private PessoasParaVinculo $pessoas,
        private CatalogoIgrejas $igrejas,
    ) {}

    public function permitido(): bool
    {
        return $this->alcance->igrejasCom(Permissao::VinculosDecidir) !== [];
    }

    /** @return array{itens: list<array<string, mixed>>, total: int} */
    public function executar(int $pagina, int $porPagina): array
    {
        ['itens' => $pedidos, 'total' => $total] = $this->pedidos->pendentes(
            $this->alcance->igrejasCom(Permissao::VinculosDecidir),
            $pagina,
            $porPagina,
        );
        $contatos = $this->pedidos->contatos(array_map(static fn (PedidoDeVinculo $p): int => $p->contaId, $pedidos));
        $igrejas = $this->igrejas->resumo(array_values(array_unique(array_map(static fn (PedidoDeVinculo $p): int => $p->igrejaId, $pedidos))));

        $sugestoes = $this->sugestoes($pedidos, $contatos);
        $comConta = $this->pedidos->pessoasComConta(array_values(array_unique(array_column(array_merge(...$sugestoes), 'id'))));

        return ['total' => $total, 'itens' => array_map(static function (PedidoDeVinculo $pedido) use ($contatos, $igrejas, $sugestoes, $comConta): array {
            $contato = $contatos[$pedido->contaId] ?? null;

            return [
                'uuid' => $pedido->uuid,
                'igreja' => $igrejas[$pedido->igrejaId] ?? null,
                'nome' => $pedido->nome,
                'nascimento' => $pedido->nascimento,
                'mensagem' => $pedido->mensagem,
                'pedido_em' => $pedido->pedidoEm,
                'contatos' => [
                    'email' => $contato?->email,
                    'email_verificado' => $contato !== null && $contato->emailVerificado,
                    'celular' => $contato?->celular,
                    'celular_verificado' => $contato !== null && $contato->celularVerificado,
                ],
                'sugestoes' => array_map(static fn (array $pessoa): array => [
                    'uuid' => $pessoa['uuid'],
                    'nome' => $pessoa['nome'],
                    'motivos' => $pessoa['motivos'],
                    'tem_conta' => in_array($pessoa['id'], $comConta, true),
                ], $sugestoes[$pedido->id]),
                'acoes' => ['ligar', 'criar', 'recusar'],
            ];
        }, $pedidos)];
    }

    /**
     * A semelhança de nomes é a parte cara da fila: uma consulta por página, com a duração no log (PERF-002).
     *
     * @param  list<PedidoDeVinculo>  $pedidos
     * @param  array<int, ContatosDeQuemPediu>  $contatos  pelo id da conta
     * @return array<int, list<array{id: int, uuid: string, nome: string, motivos: list<string>}>> pelo id do pedido
     */
    private function sugestoes(array $pedidos, array $contatos): array
    {
        if ($pedidos === []) {
            return [];
        }

        $buscas = [];
        foreach ($pedidos as $pedido) {
            $contato = $contatos[$pedido->contaId] ?? null;
            $buscas[$pedido->id] = [
                'igreja_id' => $pedido->igrejaId,
                'nome' => $pedido->nome,
                'email' => $contato?->emailConfiavel(),
                'celular' => $contato?->celularConfiavel(),
            ];
        }

        $inicio = microtime(true);
        $sugestoes = $this->pessoas->sugerir($buscas);
        Log::info('membro.vinculo_sugestoes', [
            'entity' => 'pedido_vinculo',
            'status' => 'success',
            'count' => count($pedidos),
            'duration_ms' => (int) round((microtime(true) - $inicio) * 1000),
        ]);

        return $sugestoes;
    }
}
