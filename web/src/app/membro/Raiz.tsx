import type { QueryClient } from '@tanstack/react-query'
import { RouterProvider } from '@tanstack/react-router'
import type { ReactNode } from 'react'
import type { InstanciaI18n } from '../../shared/i18n'
import { ProvedoresBase } from '../../shared/ui'
import { FronteiraDaEntrada } from '../FronteiraDaEntrada'
import type { criarRoteador } from './roteador'
import { SessaoMembro } from './SessaoMembro'

interface Props {
  roteador: ReturnType<typeof criarRoteador>
  i18n: InstanciaI18n
  clienteConsulta: QueryClient
}

/** Raiz da entrada `membro` (OIK-ADR-0019 §1): tema, i18n, consultas, Error Boundary e sessão. */
export function Raiz({ roteador, i18n, clienteConsulta }: Props): ReactNode {
  return (
    <ProvedoresBase i18n={i18n} clienteConsulta={clienteConsulta}>
      <FronteiraDaEntrada entrada="membro">
        <SessaoMembro clienteConsulta={clienteConsulta} roteador={roteador}>
          <RouterProvider router={roteador} />
        </SessaoMembro>
      </FronteiraDaEntrada>
    </ProvedoresBase>
  )
}
