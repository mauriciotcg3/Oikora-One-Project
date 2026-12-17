import type { QueryClient } from '@tanstack/react-query'
import { useEffect, type ReactNode } from 'react'
import { chaveMe, type Me } from '../../features/Identidade'
import { configurarSessao } from '../../shared/http'
import { irAoLogin, type criarRoteador } from './roteador'

const CANAL_ABAS = 'oikora-membro'

interface Props {
  clienteConsulta: QueryClient
  roteador: ReturnType<typeof criarRoteador>
  children: ReactNode
}

/**
 * Comportamentos de sessão da entrada `membro`: 401 vai ao login guardando o destino e 409
 * `organizacao_trocada` recarrega esta aba e avisa as outras. Aqui não há elevação: ela é só do painel.
 */
export function SessaoMembro({ clienteConsulta, roteador, children }: Props): ReactNode {
  useEffect(() => {
    const canal = typeof BroadcastChannel === 'undefined' ? null : new BroadcastChannel(CANAL_ABAS)
    const recarregar = (): void => {
      clienteConsulta.clear()
      window.location.reload()
    }
    if (canal) canal.onmessage = recarregar

    const desligar = configurarSessao({
      entrada: 'membro',
      organizacaoEsperada: () => clienteConsulta.getQueryData<Me | null>(chaveMe)?.organizacao_ativa?.id,
      aoNaoAutenticado: () => irAoLogin(roteador),
      aoOrganizacaoTrocada: () => {
        canal?.postMessage({ tipo: 'organizacao_trocada' })
        recarregar()
      },
    })

    return () => {
      desligar()
      canal?.close()
    }
  }, [clienteConsulta, roteador])

  return children
}
