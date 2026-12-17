import Box from '@mui/material/Box'
import { Link } from '@tanstack/react-router'
import type { ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import type { RotaDeEscalas } from '../../features/Escalas'
import { CAMINHOS } from './caminhos'

interface Props {
  rotas: readonly RotaDeEscalas[]
  /** A pessoa lidera ou monta escala de algum ministério. Só orienta o menu: a API decide cada acesso. */
  lidera: boolean
}

export function Navegacao({ rotas, lidera }: Props): ReactNode {
  const { t } = useTranslation('membro')
  const itens = [
    { para: CAMINHOS.inicio as string, rotulo: 'membro:shell.inicio' },
    ...rotas.flatMap(({ caminho, menu }) => (menu && (menu.exige === undefined || lidera) ? [{ para: `/${caminho}`, rotulo: menu.rotulo }] : [])),
  ]
  return (
    <Box
      component="nav"
      aria-label={t('shell.navegacao')}
      sx={{ position: 'sticky', bottom: 0, bgcolor: 'background.paper', borderTop: 1, borderColor: 'divider', pb: 'env(safe-area-inset-bottom)' }}
    >
      <Box component="ul" sx={{ listStyle: 'none', m: 0, px: 1, py: 0.75, maxWidth: 960, mx: 'auto', display: 'flex', gap: 0.5 }}>
        {itens.map(({ para, rotulo }) => (
          <Box component="li" key={para} sx={{ flex: 1, minWidth: 0 }}>
            <Box
              component={Link}
              to={para}
              activeOptions={{ exact: para === CAMINHOS.inicio }}
              sx={{
                display: 'grid',
                placeItems: 'center',
                minHeight: 48,
                px: 1,
                borderRadius: 999,
                color: 'text.secondary',
                fontWeight: 500,
                textAlign: 'center',
                textDecoration: 'none',
                '&[aria-current="page"]': { bgcolor: 'rgba(var(--mui-palette-primary-mainChannel) / 0.12)', color: 'primary.main', fontWeight: 600 },
              }}
            >
              {t(rotulo)}
            </Box>
          </Box>
        ))}
      </Box>
    </Box>
  )
}
