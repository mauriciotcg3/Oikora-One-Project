import type { operations } from '@oikora/api-contrato'
import { requisitar } from '../../../shared/http'

type RespostaResumoOperacional = operations['modules.autorizacao.presentation.resumoOperacional']['responses'][200]['content']['application/json']

export type ResumoOperacionalAutorizacao = RespostaResumoOperacional['data']

export async function obterResumoOperacionalAutorizacao(): Promise<ResumoOperacionalAutorizacao> {
  const resposta = await requisitar<RespostaResumoOperacional>('GET', '/painel/autorizacao/solicitacoes/resumo-operacional')
  return resposta.data
}
