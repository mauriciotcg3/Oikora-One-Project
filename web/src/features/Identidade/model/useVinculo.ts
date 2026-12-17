import { useMutation, useQuery, useQueryClient, type UseMutationResult, type UseQueryResult } from '@tanstack/react-query'
import { buscarIgrejas, lerPedidos, pedirVinculo, type IgrejaPublica, type NovoPedido, type PedidoDeVinculo, type ResultadoPedido } from '../api/vinculo'

const chavePedidos = ['identidade', 'pedidos-vinculo'] as const

export function usePedidos(): UseQueryResult<PedidoDeVinculo[]> {
  return useQuery({ queryKey: chavePedidos, queryFn: lerPedidos, retry: 1 })
}

/** `termo` vazio não busca. */
export function useBuscaDeIgrejas(termo: string): UseQueryResult<IgrejaPublica[]> {
  return useQuery({ queryKey: ['identidade', 'igrejas', termo], queryFn: () => buscarIgrejas(termo), enabled: termo !== '', retry: false })
}

export function usePedirVinculo(): UseMutationResult<ResultadoPedido, Error, NovoPedido> {
  const cliente = useQueryClient()
  return useMutation({ mutationFn: pedirVinculo, onSuccess: () => cliente.invalidateQueries({ queryKey: chavePedidos }) })
}
