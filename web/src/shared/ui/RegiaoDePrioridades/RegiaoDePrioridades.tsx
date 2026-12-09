import Box from '@mui/material/Box'
import Chip from '@mui/material/Chip'
import Paper from '@mui/material/Paper'
import Typography from '@mui/material/Typography'
import { useId, type ReactNode } from 'react'

export type NivelDePrioridade = 'alta' | 'media' | 'baixa'

export interface PrioridadeOperacional {
  id: string
  titulo: string
  descricao: string
  prioridade: NivelDePrioridade
  indicador?: ReactNode
  acao?: ReactNode
}

export interface RegiaoDePrioridadesProps {
  titulo: string
  prioridades: readonly PrioridadeOperacional[]
}

const ROTULOS: Record<NivelDePrioridade, string> = {
  alta: 'Prioridade alta',
  media: 'Prioridade média',
  baixa: 'Prioridade baixa',
}

/** Lista prioridades na ordem recebida; nivel e significado permanecem textuais, nunca apenas em cor. */
export function RegiaoDePrioridades({ titulo, prioridades }: RegiaoDePrioridadesProps): ReactNode {
  const idTitulo = useId()
  return (
    <Box component="section" aria-labelledby={idTitulo} sx={{ display: 'grid', gap: 2, minWidth: 0 }}>
      <Typography id={idTitulo} component="h2" variant="h5">{titulo}</Typography>
      <Box component="ol" sx={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(min(100%, 18rem), 1fr))', gap: 2, m: 0, p: 0, listStyle: 'none' }}>
        {prioridades.map((item) => (
          <Paper component="li" key={item.id} variant="outlined" sx={{ display: 'grid', alignContent: 'start', gap: 1.5, p: 2.5, minWidth: 0 }}>
            <Box sx={{ display: 'flex', flexWrap: 'wrap', alignItems: 'center', justifyContent: 'space-between', gap: 1 }}>
              <Typography component="h3" variant="h6">{item.titulo}</Typography>
              <Chip label={ROTULOS[item.prioridade]} size="small" color={item.prioridade === 'alta' ? 'error' : item.prioridade === 'media' ? 'warning' : 'default'} />
            </Box>
            <Typography color="text.secondary">{item.descricao}</Typography>
            {item.indicador}
            {item.acao && <Box sx={{ justifySelf: 'start' }}>{item.acao}</Box>}
          </Paper>
        ))}
      </Box>
    </Box>
  )
}
