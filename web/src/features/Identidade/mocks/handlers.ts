import { http, HttpResponse } from 'msw/http'

// API simulada do login para o `pnpm dev` sem backend (mesmo contrato de api/autenticacao.ts).
// Senha `oikora123` pede o código; código `123456` ou recuperação `ABCD-1234` entram;
// senha `bloqueada` simula muitas tentativas; qualquer outra senha não confere.
// Área do membro: criar conta, buscar igreja (`central`) e pedir vínculo; o pedido fica sempre pendente.

const API = '*/api/v1'
let canalAtual: 'email' | 'whatsapp' = 'email'

const mascararEmail = (email: string): string => {
  const [usuario = '', dominio = 'exemplo.com'] = email.split('@')
  return `${usuario.slice(0, 1)}•••@${dominio}`
}
const mascararCelular = (e164: string): string => `(${e164.slice(3, 5)}) •••••-${e164.slice(-4)}`
const destinoDe = (canal: 'email' | 'whatsapp', identificador: string): string =>
  canal === 'email'
    ? identificador.includes('@') ? mascararEmail(identificador) : 'm•••@exemplo.com'
    : identificador.includes('@') ? '(11) •••••-4321' : mascararCelular(identificador)

let ultimoIdentificador = ''
let contaSimulada: { email: string | null; celular: string | null; verificado: boolean } | null = null
let pedidosSimulados: object[] = []
const IGREJA_SIMULADA = { id: '0193a1b2-0000-7000-8000-000000000001', nome: 'Igreja Central', cidade: 'Campinas' }

export const handlersIdentidade = [
  http.get('*/sanctum/csrf-cookie', () => new HttpResponse(null, { status: 204 })),

  http.post(`${API}/auth/login`, async ({ request }) => {
    const { identificador, senha } = (await request.json()) as { identificador: string; senha: string }
    if (senha === 'bloqueada') return HttpResponse.json({ codigo: 'muitas_tentativas', request_id: 'simulado' }, { status: 429 })
    if (senha !== 'oikora123') {
      return HttpResponse.json({ message: 'Os dados não conferem.', errors: { identificador: ['auth.failed'] } }, { status: 422 })
    }
    ultimoIdentificador = identificador
    canalAtual = identificador.includes('@') ? 'email' : 'whatsapp'
    return HttpResponse.json(
      { codigo: 'dois_fatores_necessario', canal: canalAtual, destino: destinoDe(canalAtual, identificador), request_id: 'simulado' },
      { status: 403 },
    )
  }),

  http.post(`${API}/auth/logout`, () => {
    contaSimulada = null
    return new HttpResponse(null, { status: 204 })
  }),

  http.post(`${API}/auth/contas`, async ({ request }) => {
    const { contato } = (await request.json()) as { contato: string }
    const email = contato.includes('@')
    contaSimulada = { email: email ? contato : null, celular: email ? null : contato, verificado: false }
    pedidosSimulados = []
    return HttpResponse.json({ data: { contato: email ? 'email' : 'celular' } }, { status: 201 })
  }),

  http.post(`${API}/conta/verificacao/:tipo`, () => new HttpResponse(null, { status: 204 })),

  http.post(`${API}/conta/verificacao/:tipo/confirmar`, async ({ request }) => {
    const { codigo } = (await request.json()) as { codigo: string }
    if (codigo !== '123456' || !contaSimulada) return HttpResponse.json({ errors: { codigo: ['invalid'] } }, { status: 422 })
    contaSimulada.verificado = true
    return new HttpResponse(null, { status: 204 })
  }),

  http.get(`${API}/me`, () => {
    if (!contaSimulada) return HttpResponse.json({ message: 'Unauthenticated.' }, { status: 401 })
    const { email, celular, verificado } = contaSimulada
    return HttpResponse.json({
      data: {
        conta: { id: 'simulada', email, email_verificado: email !== null && verificado, celular, celular_verificado: celular !== null && verificado },
        organizacao_ativa: null,
        organizacoes: [],
        autorizacao: { capacidades: [] },
        lideranca: { ministerios_liderados: [], ministerios_que_monta: [] },
        dois_fatores: { canal: null, obrigatorio: false },
      },
    })
  }),

  http.get(`${API}/igrejas/busca`, ({ request }) => {
    const termo = (new URL(request.url).searchParams.get('q') ?? '').toLowerCase()
    return HttpResponse.json({ data: IGREJA_SIMULADA.nome.toLowerCase().includes(termo) ? [IGREJA_SIMULADA] : [] })
  }),

  http.get(`${API}/conta/pedidos-vinculo`, () => HttpResponse.json({ data: pedidosSimulados })),

  http.post(`${API}/conta/pedidos-vinculo`, () => {
    const pedido = { id: 'simulado', igreja: { id: IGREJA_SIMULADA.id, nome: IGREJA_SIMULADA.nome }, estado: 'pendente', motivo: null }
    pedidosSimulados = [pedido]
    return HttpResponse.json({ data: pedido }, { status: 201 })
  }),

  http.post(`${API}/auth/2fa/enviar`, async ({ request }) => {
    const { canal } = (await request.json()) as { canal: 'email' | 'whatsapp' }
    canalAtual = canal
    return HttpResponse.json({ canal, destino: destinoDe(canal, ultimoIdentificador) })
  }),

  http.post(`${API}/auth/2fa/confirmar`, async ({ request }) => {
    const corpo = (await request.json()) as { codigo?: string; codigo_recuperacao?: string }
    const valido = corpo.codigo === '123456' || corpo.codigo_recuperacao?.replace(/[^A-Z0-9]/gi, '').toUpperCase() === 'ABCD1234'
    if (valido) {
      const email = ultimoIdentificador.includes('@')
      contaSimulada = { email: email ? ultimoIdentificador : null, celular: email ? null : ultimoIdentificador, verificado: true }
    }
    return valido
      ? new HttpResponse(null, { status: 204 })
      : HttpResponse.json({ message: 'Código inválido.', errors: { codigo: ['invalid'] } }, { status: 422 })
  }),

  http.post(`${API}/auth/senha/esqueci`, () => new HttpResponse(null, { status: 204 })),
]
