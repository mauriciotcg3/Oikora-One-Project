import { useQuery, type UseQueryResult } from '@tanstack/react-query'
import { obterResumoOperacionalAutorizacao, type ResumoOperacionalAutorizacao } from './api'

export function useResumoOperacionalAutorizacao(
  organizacaoId: string | null,
  ativo: boolean,
): UseQueryResult<ResumoOperacionalAutorizacao> {
  return useQuery({
    queryKey: ['autorizacao', 'resumo-operacional', organizacaoId],
    queryFn: obterResumoOperacionalAutorizacao,
    enabled: ativo && organizacaoId !== null,
    retry: false,
  })
}
