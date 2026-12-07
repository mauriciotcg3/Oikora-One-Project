import type { operations } from '@oikora/api-contrato'
import { requisitar } from '../../../shared/http'

type RespostaResumoOperacional = operations['modules.pessoas.presentation.resumoOperacional']['responses'][200]['content']['application/json']

export type ResumoOperacionalPessoas = RespostaResumoOperacional['data']

export async function obterResumoOperacionalPessoas(): Promise<ResumoOperacionalPessoas> {
  const resposta = await requisitar<RespostaResumoOperacional>('GET', '/painel/pessoas/resumo-operacional')
  return resposta.data
}
