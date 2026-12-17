import type { ReactNode } from 'react'
import { FronteiraDaEntrada } from '../FronteiraDaEntrada'

/** Error Boundary da entrada `painel`. */
export function FronteiraDeErro({ children }: { children: ReactNode }): ReactNode {
  return <FronteiraDaEntrada entrada="painel">{children}</FronteiraDaEntrada>
}
