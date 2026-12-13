<?php

namespace App\Modules\Pessoas\Presentation;

use App\Modules\Autorizacao\Contracts\AlcanceAtual;
use App\Modules\Autorizacao\Domain\Permissao;
use App\Modules\Pessoas\Application\Consultas\ResumoOperacionalPessoas;
use App\Shared\Presentation\ResumoOperacional;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

final readonly class ResumoOperacionalController
{
    public function __construct(
        private AlcanceAtual $alcance,
        private ResumoOperacionalPessoas $resumo,
    ) {}

    /**
     * @response array{data: array{gerado_em: string, alcance: array{tipo: 'organizacao'|'igreja'|'igrejas', id: int|null}, indicadores: list<array{chave: string, rotulo: string, valor: int, criterio: string, referencia_temporal: string, prioridade: 'informacao'|'acao', destino: string}>, avisos_de_disponibilidade: list<array{codigo: string, mensagem: string}>}}
     */
    public function __invoke(): JsonResponse
    {
        $igrejas = $this->alcance->igrejasCom(Permissao::PessoasVer);
        $escopo = $this->escopo(Permissao::PessoasVer, $igrejas);
        if ($igrejas === []) {
            return new JsonResponse(ResumoOperacional::envelope($escopo, [], [[
                'codigo' => 'pessoas_nao_autorizado',
                'mensagem' => 'Os indicadores de pessoas não estão disponíveis para o alcance atual.',
            ]]));
        }

        $indicadores = [
            ResumoOperacional::indicador('pessoas_ativas', 'Pessoas ativas', $this->resumo->ativas(), 'Pessoas ativas fora da lixeira no alcance atual', 'informacao', '/pessoas?situacao=ativa'),
            ResumoOperacional::indicador('fichas_incompletas', 'Fichas incompletas', $this->resumo->fichasIncompletas(), 'Fichas sem algum campo obrigatório do vínculo no alcance atual', 'acao', '/pessoas?ficha_incompleta=1'),
        ];

        if ($this->alcance->igrejasCom(Permissao::PessoasMesclar) !== []) {
            $indicadores[] = ResumoOperacional::indicador('possiveis_duplicidades', 'Possíveis duplicidades', $this->resumo->duplicidades(), 'Pares que atendem aos critérios vigentes de possível duplicidade', 'acao', '/pessoas/operacoes?aba=duplicados');
        }

        $origens = $this->alcance->igrejasCom(Permissao::TransferenciasAprovar);
        $destinos = $this->alcance->igrejasCom(Permissao::TransferenciasSolicitar);
        if ($origens !== [] || $destinos !== []) {
            $indicadores[] = ResumoOperacional::indicador('transferencias_pendentes', 'Transferências pendentes', $this->resumo->transferenciasPendentes($origens, $destinos), 'Pedidos de transferência ainda não decididos e visíveis ao ator', 'acao', '/pessoas/operacoes?aba=transferencias');
        }

        Log::info('resumo_operacional.consultado', [
            'module' => 'Pessoas',
            'action' => 'consultar_resumo_operacional',
            'user_id' => $this->alcance->ator()->contaId,
            'status' => 'sucesso',
            'indicadores' => count($indicadores),
        ]);

        return new JsonResponse(ResumoOperacional::envelope($escopo, $indicadores));
    }

    /**
     * @param  list<int>  $igrejas
     * @return array{tipo: 'organizacao'|'igreja'|'igrejas', id: int|null}
     */
    private function escopo(Permissao $permissao, array $igrejas): array
    {
        if ($this->alcance->temNaOrganizacao($permissao)) {
            return ['tipo' => 'organizacao', 'id' => $this->alcance->ator()->organizacaoId];
        }

        return count($igrejas) === 1
            ? ['tipo' => 'igreja', 'id' => $igrejas[0]]
            : ['tipo' => 'igrejas', 'id' => null];
    }
}
