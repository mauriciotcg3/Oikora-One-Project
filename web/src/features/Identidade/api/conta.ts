import { ErroHttp, renovarCsrf, requisitar } from '../../../shared/http'

// Conta, convite e organização ativa (plan.md §7; T-12, T-16, T-22):
// - GET /me → conta, organização ativa, organizações, liderança, `dois_fatores` { canal, obrigatorio }.
// - GET /membro/sessao → organização da área do membro; 403 `sem_acesso_membro` (OIK-SPEC-0006 T-01, T-11).
// - POST /auth/contas { contato, senha, senha_confirmation } → 201 já com sessão; 409 `ja_autenticado`;
//   422 `contato` (nunca diz se a conta existe) ou `senha`; 429 `muitas_tentativas`.
// - POST /conta/verificacao/{email|celular} → 204; …/confirmar { codigo } → 204; 422 código; 429.
// - PUT /me/organizacao-ativa { organizacao } → 204; 403 `organizacao_sem_acesso`.
// - POST /conta/confirmar-senha { senha } → 204; 422 senha.
// - POST /conta/2fa { canal } → { canal, codigos_recuperacao } (10 códigos, mostrados uma vez).
// - GET /convites/{token} → dados mínimos; 4xx `convite_invalido`.
// - POST /convites/{token}/aceitar → sem sessão { senha, senha_confirmation }; 409 `entre_para_aceitar`.

export interface OrganizacaoDaConta {
  id: string
  nome: string
}

export interface DadosDaConta {
  id: string
  email: string | null
  email_verificado: boolean
  celular: string | null
  celular_verificado: boolean
}

export interface Me {
  conta: DadosDaConta | null
  /** Ids dos ministérios que a Pessoa lidera e dos que pode montar a escala (OIK-ADR-0019 §3). */
  lideranca: { ministerios_liderados: string[]; ministerios_que_monta: string[] }
  organizacao_ativa: OrganizacaoDaConta | null
  organizacoes: OrganizacaoDaConta[]
  dois_fatores: { canal: string | null; obrigatorio: boolean }
}

export async function lerMe(): Promise<Me | null> {
  try {
    const resposta = await requisitar<{ data: Me }>('GET', '/me')
    return resposta.data
  } catch (erro) {
    if (erro instanceof ErroHttp && erro.status === 401) return null
    throw erro
  }
}

export interface SessaoDeMembro {
  pessoa: { id: string }
  organizacao: OrganizacaoDaConta & { cor_primaria: string | null }
}

export async function lerSessaoDeMembro(): Promise<SessaoDeMembro> {
  return (await requisitar<{ data: SessaoDeMembro }>('GET', '/membro/sessao')).data
}

/** A conta não está ligada à organização ativa (ou deixou de estar): o caminho é o pedido de vínculo. */
export function semAcessoDeMembro(erro: unknown): boolean {
  return erro instanceof ErroHttp && erro.codigo === 'sem_acesso_membro'
}

export type TipoDeContato = 'email' | 'celular'

export interface NovaConta {
  /** E-mail ou celular já normalizado. */
  contato: string
  senha: string
}

export type MotivoContaRecusada = 'contato' | 'senha' | 'muitas_tentativas' | 'falha'

export type ResultadoConta = { tipo: 'criada'; contato: TipoDeContato } | { tipo: 'ja_autenticado' } | { tipo: 'recusada'; motivo: MotivoContaRecusada }

export async function criarConta({ contato, senha }: NovaConta): Promise<ResultadoConta> {
  try {
    await renovarCsrf()
    const resposta = await requisitar<{ data: { contato: TipoDeContato } }>('POST', '/auth/contas', { contato, senha, senha_confirmation: senha })
    return { tipo: 'criada', contato: resposta.data.contato }
  } catch (erro) {
    if (!(erro instanceof ErroHttp)) return { tipo: 'recusada', motivo: 'falha' }
    if (erro.codigo === 'ja_autenticado') return { tipo: 'ja_autenticado' }
    if (erro.status === 429) return { tipo: 'recusada', motivo: 'muitas_tentativas' }
    if (erro.corpo.errors?.contato) return { tipo: 'recusada', motivo: 'contato' }
    return { tipo: 'recusada', motivo: erro.corpo.errors?.senha ? 'senha' : 'falha' }
  }
}

export type ResultadoVerificacao = 'ok' | 'codigo_incorreto' | 'muitas_tentativas' | 'falha'

async function verificar(caminho: string, corpo?: unknown): Promise<ResultadoVerificacao> {
  try {
    await requisitar<unknown>('POST', caminho, corpo)
    return 'ok'
  } catch (erro) {
    if (!(erro instanceof ErroHttp)) return 'falha'
    if (erro.status === 429) return 'muitas_tentativas'
    return erro.status === 422 && corpo !== undefined ? 'codigo_incorreto' : 'falha'
  }
}

export const pedirVerificacao = (tipo: TipoDeContato): Promise<ResultadoVerificacao> => verificar(`/conta/verificacao/${tipo}`)

export const confirmarVerificacao = (tipo: TipoDeContato, codigo: string): Promise<ResultadoVerificacao> =>
  verificar(`/conta/verificacao/${tipo}/confirmar`, { codigo })

export async function escolherOrganizacao(organizacao: string): Promise<void> {
  await requisitar<unknown>('PUT', '/me/organizacao-ativa', { organizacao })
}

export type CanalCadastro = 'email' | 'whatsapp'

/** `false` quando a senha não confere (422). */
export async function confirmarSenha(senha: string): Promise<boolean> {
  try {
    await requisitar<unknown>('POST', '/conta/confirmar-senha', { senha })
    return true
  } catch (erro) {
    if (erro instanceof ErroHttp && erro.status === 422) return false
    throw erro
  }
}

export async function cadastrarDoisFatores(canal: CanalCadastro): Promise<string[]> {
  const resposta = await requisitar<{ canal: string; codigos_recuperacao: string[] }>('POST', '/conta/2fa', { canal })
  return resposta.codigos_recuperacao
}

export interface DadosConvite {
  organizacao: { nome: string }
  pessoa: { nome: string | null }
  papel: { nome: string | null }
  expira_em: string
}

export async function lerConvite(token: string): Promise<DadosConvite | null> {
  try {
    return await requisitar<DadosConvite>('GET', `/convites/${encodeURIComponent(token)}`)
  } catch (erro) {
    if (erro instanceof ErroHttp && erro.status >= 400 && erro.status < 500) return null
    throw erro
  }
}

export type ResultadoAceite = 'aceito' | 'entre_para_aceitar' | 'invalido'

export async function aceitarConvite(token: string, senha?: string): Promise<ResultadoAceite> {
  await renovarCsrf()
  try {
    await requisitar<unknown>(
      'POST',
      `/convites/${encodeURIComponent(token)}/aceitar`,
      senha === undefined ? {} : { senha, senha_confirmation: senha },
    )
    return 'aceito'
  } catch (erro) {
    if (erro instanceof ErroHttp && erro.codigo === 'entre_para_aceitar') return 'entre_para_aceitar'
    if (erro instanceof ErroHttp && erro.codigo === 'convite_invalido') return 'invalido'
    throw erro
  }
}
