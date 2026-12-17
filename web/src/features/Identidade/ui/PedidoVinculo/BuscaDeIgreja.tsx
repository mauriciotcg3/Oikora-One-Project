import Box from '@mui/material/Box'
import Button from '@mui/material/Button'
import FormControl from '@mui/material/FormControl'
import FormControlLabel from '@mui/material/FormControlLabel'
import FormLabel from '@mui/material/FormLabel'
import Radio from '@mui/material/Radio'
import RadioGroup from '@mui/material/RadioGroup'
import TextField from '@mui/material/TextField'
import Typography from '@mui/material/Typography'
import { useState, type FormEvent, type ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import type { IgrejaPublica } from '../../api/vinculo'
import { useBuscaDeIgrejas } from '../../model/useVinculo'
import { AvisoErro } from '../partes'

const LETRAS_MINIMAS = 3

interface Props {
  escolhida: IgrejaPublica | null
  aoEscolher: (igreja: IgrejaPublica | null) => void
}

/** Busca pública por nome ou cidade; só busca ao enviar, para não gastar o limite de pedidos a cada letra. */
export function BuscaDeIgreja({ escolhida, aoEscolher }: Props): ReactNode {
  const { t } = useTranslation('identidade')
  const [texto, setTexto] = useState('')
  const [termo, setTermo] = useState('')
  const [curta, setCurta] = useState(false)
  const busca = useBuscaDeIgrejas(termo)

  const buscar = (evento: FormEvent): void => {
    evento.preventDefault()
    const limpo = texto.trim()
    setCurta(limpo.length < LETRAS_MINIMAS)
    if (limpo.length < LETRAS_MINIMAS) return
    aoEscolher(null)
    if (limpo === termo) void busca.refetch()
    else setTermo(limpo)
  }

  return (
    <>
      <Box component="form" role="search" noValidate onSubmit={buscar} sx={{ display: 'flex', flexWrap: 'wrap', alignItems: 'flex-start', gap: 1 }}>
        <TextField
          id="busca-igreja"
          label={t('vinculo.busca')}
          value={texto}
          onChange={(evento) => setTexto(evento.target.value)}
          error={curta}
          helperText={curta ? t('vinculo.buscaCurta') : undefined}
          sx={{ flex: '1 1 220px' }}
        />
        <Button type="submit" variant="outlined" loading={busca.isFetching} sx={{ minHeight: 52 }}>
          {t('vinculo.buscar')}
        </Button>
      </Box>
      {busca.isError && <AvisoErro>{t('vinculo.buscaFalhou')}</AvisoErro>}
      {busca.data?.length === 0 && <Typography role="status">{t('vinculo.nenhuma')}</Typography>}
      {busca.data && busca.data.length > 0 && (
        <FormControl>
          <FormLabel id="rotulo-igrejas">{t('vinculo.escolha')}</FormLabel>
          <RadioGroup
            aria-labelledby="rotulo-igrejas"
            value={escolhida?.id ?? ''}
            onChange={(_evento, id) => aoEscolher(busca.data.find((igreja) => igreja.id === id) ?? null)}
          >
            {busca.data.map(({ id, nome, cidade }) => (
              <FormControlLabel key={id} value={id} control={<Radio />} label={cidade ? `${nome} — ${cidade}` : nome} sx={{ minHeight: 44 }} />
            ))}
          </RadioGroup>
        </FormControl>
      )}
    </>
  )
}
