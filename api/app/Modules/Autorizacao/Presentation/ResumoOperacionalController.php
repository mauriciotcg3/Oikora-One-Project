<?php

namespace App\Modules\Autorizacao\Presentation;

use App\Modules\Autorizacao\Application\Solicitacoes\Decisoes;
use App\Modules\Autorizacao\Application\Solicitacoes\ResumoOperacionalSolicitacoes;
use App\Modules\Autorizacao\Contracts\AlcanceAtual;
use App\Modules\Autorizacao\Domain\Permissao;
use App\Shared\Presentation\ResumoOperacional;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

final readonly class ResumoOperacionalController
{
    public function __construct(
        private AlcanceAtual $alcance,
        private Decisoes $decisoes,
        private ResumoOperacionalSolicitacoes $resumo,
    ) {}

    /**
     * @response array{data: array{gerado_em: string, alcance: array{tipo: 'organizacao'|'igreja'|'igrejas', id: int|null}, indicadores: list<array{chave: string, rotulo: string, valor: int, criterio: string, referencia_temporal: string, prioridade: 'informacao'|'acao', destino: string}>, avisos_de_disponibilidade: list<array{codigo: string, mensagem: string}>}}
     */
    public function __invoke(): JsonResponse
    {
        $igrejas = $this->alcance->igrejasCom(Permissao::SolicitacoesPermissaoAprovar);
        $escopo = $this->escopo(Permissao::SolicitacoesPermissaoAprovar, $igrejas);
        if ($this->decisoes->decisorNegado() !== null) {
            return new JsonResponse(ResumoOperacional::envelope($escopo, [], [[
                'codigo' => 'solicitacoes_nao_autorizado',
                'mensagem' => 'Os indicadores de solicitações não estão disponíveis para o ator atual.',
            ]]));
        }

        $total = $this->resumo->decidiveisPor($this->alcance->ator()->acessoId);
        $indicadores = [
            ResumoOperacional::indicador('solicitacoes_pendentes', 'Solicitações pendentes', $total, 'Solicitações pendentes de terceiros integralmente cobertas pelo teto do administrador atual', 'acao', '/solicitacoes?visao=aprovaveis'),
        ];

        Log::info('resumo_operacional.consultado', [
            'module' => 'Autorizacao',
            'action' => 'consultar_resumo_operacional_solicitacoes',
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
