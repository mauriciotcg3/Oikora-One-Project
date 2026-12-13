import { useQuery, type UseQueryResult } from '@tanstack/react-query'
import { obterResumoOperacionalPessoas, type ResumoOperacionalPessoas } from './api'

export function useResumoOperacionalPessoas(
  organizacaoId: string | null,
  ativo: boolean,
): UseQueryResult<ResumoOperacionalPessoas> {
  return useQuery({
    queryKey: ['pessoas', 'resumo-operacional', organizacaoId],
    queryFn: obterResumoOperacionalPessoas,
    enabled: ativo && organizacaoId !== null,
    retry: false,
  })
}
