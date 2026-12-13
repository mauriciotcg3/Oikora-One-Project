import { useMutation, useQuery, useQueryClient, type UseMutationResult, type UseQueryResult } from '@tanstack/react-query'
import { escolherOrganizacao, lerConvite, lerMe, type DadosConvite, type Me } from '../api/conta'

// Estado de servidor da conta (FE-STATE-001): `/me` e o convite em cache curto; trocar de organização
// descarta todo o cache, porque cada dado do painel é da organização ativa.

export const chaveMe = ['identidade', 'me'] as const

export function useMe(): UseQueryResult<Me | null> {
  return useQuery({ queryKey: chaveMe, queryFn: lerMe, staleTime: 30_000 })
}

export function useConvite(token: string): UseQueryResult<DadosConvite | null> {
  return useQuery({ queryKey: ['identidade', 'convite', token], queryFn: () => lerConvite(token), staleTime: Infinity })
}

export function useEscolherOrganizacao(aoConcluir?: () => void): UseMutationResult<void, Error, string> {
  const cliente = useQueryClient()
  return useMutation({
    mutationFn: escolherOrganizacao,
    // `reset`, não `invalidate`: o dado da organização anterior sai do cache na hora. Com `invalidate`
    // ele ficava até o `/me` novo chegar, e os pedidos refeitos saíam com X-Organizacao-Esperada antiga,
    // voltavam 409 e recarregavam esta aba e as outras (T-45). Sem `/me` em cache, o pedido vai sem o
    // cabeçalho e o servidor usa a organização acabada de escolher.
    onSuccess: async () => {
      await cliente.resetQueries()
      aoConcluir?.()
    },
  })
}
