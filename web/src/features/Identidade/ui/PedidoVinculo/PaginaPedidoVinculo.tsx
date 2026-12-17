import Button from '@mui/material/Button'
import { useState, type ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { EstadoAviso, EstadoCarregando, EstadoErro } from '../../../../shared/ui'
import type { IgrejaPublica } from '../../api/vinculo'
import { usePedidos } from '../../model/useVinculo'
import { Cabecalho, Tela } from '../partes'
import { BuscaDeIgreja } from './BuscaDeIgreja'
import { FormularioPedido } from './FormularioPedido'

interface Props {
  /** A pessoa pediu para conferir, ou a API disse que a conta já tem vínculo: quem chama relê o `/me`. */
  aoVincular: () => void
}

/**
 * Pedido de vínculo à igreja (OIK-ADR-0003 §6): buscar, escolher e enviar; com pedido pendente, mostra que
 * aguarda a secretaria; recusado, mostra o motivo e deixa pedir de novo.
 */
export function PaginaPedidoVinculo({ aoVincular }: Props): ReactNode {
  const { t } = useTranslation('identidade')
  const pedidos = usePedidos()
  const [igreja, setIgreja] = useState<IgrejaPublica | null>(null)

  if (pedidos.isPending) return <EstadoCarregando texto={t('vinculo.carregando')} />
  if (pedidos.isError) {
    return (
      <EstadoErro
        titulo={t('vinculo.erroTitulo')}
        texto={t('vinculo.erroTexto')}
        rotuloTentar={t('vinculo.tentarDeNovo')}
        aoTentarDeNovo={() => void pedidos.refetch()}
      />
    )
  }

  const verificar = (): void => {
    void pedidos.refetch()
    aoVincular()
  }
  const ultimo = pedidos.data[0]
  if (ultimo?.estado === 'pendente') {
    return (
      <Tela rotuloId="titulo-vinculo">
        <Cabecalho id="titulo-vinculo" titulo={t('vinculo.aguardandoTitulo')} focar>
          {t('vinculo.aguardandoTexto', { igreja: ultimo.igreja.nome })}
        </Cabecalho>
        <Button variant="outlined" disabled={pedidos.isFetching} onClick={verificar} sx={{ justifySelf: 'start' }}>
          {t('vinculo.verificar')}
        </Button>
      </Tela>
    )
  }

  return (
    <Tela rotuloId="titulo-vinculo">
      <Cabecalho id="titulo-vinculo" titulo={t('vinculo.titulo')}>
        {t('vinculo.subtitulo')}
      </Cabecalho>
      {ultimo?.estado === 'recusado' && (
        <EstadoAviso titulo={t('vinculo.recusadoTitulo', { igreja: ultimo.igreja.nome })} texto={ultimo.motivo ?? undefined} />
      )}
      <BuscaDeIgreja escolhida={igreja} aoEscolher={setIgreja} />
      {igreja && <FormularioPedido igreja={igreja.id} aoDecidir={verificar} />}
    </Tela>
  )
}
