<?php

namespace App\Modules\Avisos\Presentation;

use App\Modules\Avisos\Application\ResumoOperacionalAvisos;
use App\Shared\Presentation\ResumoOperacional;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

final readonly class ResumoOperacionalController
{
    public function __construct(private ResumoOperacionalAvisos $resumo) {}

    /**
     * @response array{data: array{gerado_em: string, alcance: array{tipo: 'organizacao', id: int}, indicadores: list<array{chave: string, rotulo: string, valor: int, criterio: string, referencia_temporal: string, prioridade: 'informacao'|'acao', destino: string}>, avisos_de_disponibilidade: list<array{codigo: string, mensagem: string}>}}
     */
    public function __invoke(Request $request): JsonResponse
    {
        $contaId = (int) $request->user()?->getAuthIdentifier();
        $organizacaoId = (int) $request->attributes->get('organizacao_id');
        $totais = $this->resumo->daConta($contaId);
        $indicadores = [
            ResumoOperacional::indicador('avisos_nao_lidos', 'Avisos não lidos', $totais['nao_lidos'], 'Avisos ainda não lidos destinados à conta atual', 'informacao', '/avisos?nao_lidos=1'),
        ];
        if ($totais['acionaveis'] > 0) {
            $indicadores[] = ResumoOperacional::indicador('avisos_acionaveis', 'Avisos com ação disponível', $totais['acionaveis'], 'Avisos não lidos da conta atual com destino consultável', 'acao', '/avisos?nao_lidos=1');
        }

        Log::info('resumo_operacional.consultado', [
            'module' => 'Avisos',
            'action' => 'consultar_resumo_operacional',
            'user_id' => $contaId,
            'status' => 'sucesso',
            'indicadores' => count($indicadores),
        ]);

        return new JsonResponse(ResumoOperacional::envelope(
            ['tipo' => 'organizacao', 'id' => $organizacaoId],
            $indicadores,
        ));
    }
}
