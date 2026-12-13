import Box from '@mui/material/Box'
import Paper from '@mui/material/Paper'
import Typography from '@mui/material/Typography'
import type { ReactNode } from 'react'

interface IndicadorBaseProps {
  rotulo: string
  criterio: string
  referencia?: string
  acao?: ReactNode
}

export type IndicadorOperacionalProps = IndicadorBaseProps & (
  | { valor: ReactNode; indisponivel?: never }
  | { valor?: never; indisponivel: string }
)

/** Indicador somente visual: recebe dados prontos e explica o que mede antes de oferecer uma acao. */
export function IndicadorOperacional({ rotulo, valor, indisponivel, criterio, referencia, acao }: IndicadorOperacionalProps): ReactNode {
  return (
    <Paper role="group" aria-label={rotulo} variant="outlined" sx={{ display: 'grid', gap: 1, p: 2.5, minWidth: 0, height: '100%' }}>
      <Typography component="h3" variant="subtitle2" color="text.secondary">{rotulo}</Typography>
      <Typography component="p" variant="h4" sx={{ overflowWrap: 'anywhere' }}>
        {indisponivel ?? valor}
      </Typography>
      <Box component="dl" sx={{ display: 'grid', gap: 0.5, m: 0 }}>
        <Typography component="dt" variant="caption" color="text.secondary">Critério</Typography>
        <Typography component="dd" variant="body2" sx={{ m: 0 }}>{criterio}</Typography>
        {referencia && (
          <>
            <Typography component="dt" variant="caption" color="text.secondary">Referência</Typography>
            <Typography component="dd" variant="body2" sx={{ m: 0 }}>{referencia}</Typography>
          </>
        )}
      </Box>
      {acao && <Box sx={{ alignSelf: 'end', justifySelf: 'start', pt: 1 }}>{acao}</Box>}
    </Paper>
  )
}
