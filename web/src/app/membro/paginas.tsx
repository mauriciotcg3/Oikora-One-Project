import Typography from '@mui/material/Typography'
import type { ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { AvisoContato, useMe } from '../../features/Identidade'

/** Primeira tela de quem já está ligado a uma igreja. */
export function Inicio(): ReactNode {
  const { t } = useTranslation('membro')
  const me = useMe()
  return (
    <>
      <Typography variant="h1">{t('inicio.titulo')}</Typography>
      <Typography color="text.secondary">{t('inicio.texto', { organizacao: me.data?.organizacao_ativa?.nome ?? '' })}</Typography>
      <AvisoContato />
    </>
  )
}

export function PaginaNaoEncontrada(): ReactNode {
  const { t } = useTranslation('membro')
  return (
    <>
      <Typography variant="h1">{t('naoEncontrada.titulo')}</Typography>
      <Typography color="text.secondary">{t('naoEncontrada.texto')}</Typography>
    </>
  )
}
