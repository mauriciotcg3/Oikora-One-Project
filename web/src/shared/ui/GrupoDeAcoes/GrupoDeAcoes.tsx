import Box from '@mui/material/Box'
import type { ReactNode } from 'react'

export interface GrupoDeAcoesProps {
  rotulo: string
  children: ReactNode
}

/**
 * Agrupa as acoes de uma pagina na ordem em que foram declaradas. Em largura estreita cada acao
 * pode ocupar a linha inteira; em largura maior o grupo volta ao fluxo horizontal.
 */
export function GrupoDeAcoes({ rotulo, children }: GrupoDeAcoesProps): ReactNode {
  return (
    <Box
      role="group"
      aria-label={rotulo}
      sx={{
        display: 'flex',
        flex: { xs: '1 1 100%', sm: '0 1 auto' },
        flexDirection: { xs: 'column', sm: 'row' },
        flexWrap: 'wrap',
        alignItems: { xs: 'stretch', sm: 'center' },
        gap: 1,
        minWidth: 0,
        '& > *': { minWidth: { xs: '100%', sm: 'auto' } },
      }}
    >
      {children}
    </Box>
  )
}
