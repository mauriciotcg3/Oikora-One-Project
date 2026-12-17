import Alert from '@mui/material/Alert'
import Button from '@mui/material/Button'
import { useQueryClient } from '@tanstack/react-query'
import { lazy, Suspense, useState, type ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { pedirVerificacao, type DadosDaConta, type TipoDeContato } from '../../api/conta'
import { chaveMe, useMe } from '../../model/useConta'

const ConfirmarContato = lazy(async () => ({ default: (await import('./ConfirmarContato')).ConfirmarContato }))

function contatoPendente(conta: DadosDaConta | null | undefined): { tipo: TipoDeContato; destino: string } | null {
  if (conta?.email && !conta.email_verificado) return { tipo: 'email', destino: conta.email }
  if (conta?.celular && !conta.celular_verificado) return { tipo: 'celular', destino: conta.celular }
  return null
}

/** Lembra de confirmar o contato de quem deixou para depois; some quando não há nada a confirmar. */
export function AvisoContato(): ReactNode {
  const { t } = useTranslation('identidade')
  const me = useMe()
  const cliente = useQueryClient()
  const [confirmando, setConfirmando] = useState(false)
  const [falha, setFalha] = useState<string | null>(null)
  const pendente = contatoPendente(me.data?.conta)
  if (pendente === null) return null

  const abrir = async (): Promise<void> => {
    const resultado = await pedirVerificacao(pendente.tipo)
    if (resultado === 'ok') setConfirmando(true)
    else setFalha(t(resultado === 'muitas_tentativas' ? 'erros.muitasTentativas' : 'erros.falha'))
  }

  if (confirmando) {
    return (
      <Suspense>
        <ConfirmarContato
          {...pendente}
          aoConfirmar={() => void cliente.invalidateQueries({ queryKey: chaveMe })}
          aoAdiar={() => setConfirmando(false)}
        />
      </Suspense>
    )
  }
  return (
    <Alert
      severity={falha ? 'error' : 'info'}
      action={<Button color="inherit" size="small" onClick={() => void abrir()}>{t('conta.aviso.confirmar')}</Button>}
    >
      {falha ?? t(`conta.aviso.${pendente.tipo}`)}
    </Alert>
  )
}
