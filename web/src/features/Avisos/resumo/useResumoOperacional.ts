import { useQuery, type UseQueryResult } from '@tanstack/react-query'
import { obterResumoOperacionalAvisos, type ResumoOperacionalAvisos } from './api'

export function useResumoOperacionalAvisos(organizacaoId: string | null): UseQueryResult<ResumoOperacionalAvisos> {
  return useQuery({
    queryKey: ['avisos', 'resumo-operacional', organizacaoId],
    queryFn: obterResumoOperacionalAvisos,
    enabled: organizacaoId !== null,
    retry: false,
  })
}
