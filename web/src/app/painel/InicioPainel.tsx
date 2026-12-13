import { Navigate } from '@tanstack/react-router'
import { lazy, Suspense, type ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { useMe } from '../../features/Identidade'
import { EstadoCarregando } from '../../shared/ui'

const DashboardOperacional = lazy(async () => {
  const modulo = await import('./DashboardOperacional')
  return { default: modulo.DashboardOperacional }
})

/** Entrada leve do início: mantém o desvio de 2FA e carrega a visão operacional em chunk próprio. */
export function InicioPainel(): ReactNode {
  const { t } = useTranslation('painel')
  const me = useMe()

  if (me.data?.dois_fatores.obrigatorio && me.data.dois_fatores.canal === null) {
    return <Navigate to="/dois-fatores" />
  }

  return (
    <Suspense fallback={<EstadoCarregando texto={t('inicio.carregandoDashboard')} />}>
      <DashboardOperacional />
    </Suspense>
  )
}
