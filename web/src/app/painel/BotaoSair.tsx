import Button from '@mui/material/Button'
import { useState, type ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { useSair } from '../../features/Identidade'
import { registrarEventoUi } from '../../shared/observabilidade'
import { IconeSair } from './icones'

const TELA_DE_LOGIN = '/painel/login'

/**
 * Encerra a sessão e volta ao login. A navegação é completa (não do roteador) de propósito: descarta
 * o cache de consultas e qualquer dado da conta anterior, para quem entra depois não ver nada de quem saiu.
 */
export function BotaoSair(): ReactNode {
  const { t } = useTranslation('painel')
  const sair = useSair()
  const [falhou, setFalhou] = useState(false)

  const encerrar = (): void => {
    setFalhou(false)
    sair.mutate(undefined, {
      onSuccess: () => {
        registrarEventoUi('ui.sessao_encerrada', {})
        window.location.assign(TELA_DE_LOGIN)
      },
      onError: () => setFalhou(true),
    })
  }

  return (
    <>
      <Button
        color="inherit"
        size="small"
        startIcon={<IconeSair />}
        aria-label={t('shell.sairRotulo')}
        disabled={sair.isPending}
        onClick={encerrar}
        sx={{ minWidth: 0 }}
      >
        <span className="rotulo-sair">{t('shell.sair')}</span>
      </Button>
      {falhou && (
        <span role="alert" style={{ position: 'absolute', width: 1, height: 1, overflow: 'hidden', clip: 'rect(0 0 0 0)' }}>
          {t('shell.sairFalhou')}
        </span>
      )}
    </>
  )
}
