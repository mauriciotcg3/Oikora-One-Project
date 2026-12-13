import type { operations } from '@oikora/api-contrato'
import { requisitar } from '../../../shared/http'

type RespostaResumoOperacional = operations['modules.avisos.presentation.resumoOperacional']['responses'][200]['content']['application/json']

export type ResumoOperacionalAvisos = RespostaResumoOperacional['data']

export async function obterResumoOperacionalAvisos(): Promise<ResumoOperacionalAvisos> {
  const resposta = await requisitar<RespostaResumoOperacional>('GET', '/avisos/resumo-operacional')
  return resposta.data
}
