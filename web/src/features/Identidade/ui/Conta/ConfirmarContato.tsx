import { useState, type ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { confirmarVerificacao, pedirVerificacao, type ResultadoVerificacao, type TipoDeContato } from '../../api/conta'
import { FormularioCodigo, type RespostaAcao } from '../FormularioCodigo'

interface Props {
  tipo: TipoDeContato
  /** Contato como a pessoa o conhece, para o texto "enviamos para…". */
  destino: string
  aoConfirmar: () => void
  aoAdiar: () => void
}

const MENSAGEM: Record<Exclude<ResultadoVerificacao, 'ok'>, string> = {
  codigo_incorreto: 'erros.codigoIncorreto',
  muitas_tentativas: 'erros.muitasTentativas',
  falha: 'erros.falha',
}

/** Código que prova que a pessoa recebe mensagens no contato da conta (OIK-ADR-0003 §4). */
export function ConfirmarContato({ tipo, destino, aoConfirmar, aoAdiar }: Props): ReactNode {
  const { t } = useTranslation('identidade')
  const [confirmando, setConfirmando] = useState(false)
  const responder = (resultado: ResultadoVerificacao): RespostaAcao => (resultado === 'ok' ? null : t(MENSAGEM[resultado]))

  const confirmar = async (codigo: string): Promise<RespostaAcao> => {
    setConfirmando(true)
    const resultado = await confirmarVerificacao(tipo, codigo)
    setConfirmando(false)
    if (resultado === 'ok') aoConfirmar()
    return responder(resultado)
  }

  return (
    <FormularioCodigo
      titulo={t('conta.confirmarTitulo')}
      desafio={{ canal: tipo === 'email' ? 'email' : 'whatsapp', destino }}
      aoConfirmar={confirmar}
      confirmando={confirmando}
      aoReenviar={async () => responder(await pedirVerificacao(tipo))}
      aoAdiar={aoAdiar}
    />
  )
}
