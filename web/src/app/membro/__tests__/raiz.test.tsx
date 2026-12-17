// OIK-SPEC-0006 T-11: entrada `membro` — tema da organização, login com volta ao destino e menu montado
// pelas rotas declaradas em `features/Escalas/rotas/*.tsx`.
import { createMemoryHistory } from '@tanstack/react-router'
import { render, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { http, HttpResponse } from 'msw/http'
import { readFileSync } from 'node:fs'
import { describe, expect, it } from 'vitest'
import { coletarRotas, type RotaDeEscalas } from '../../../features/Escalas'
import { servidor } from '../../../test/servidor'
import { criarClienteConsulta } from '../../clienteConsulta'
import { i18nMembro } from '../i18n'
import { Raiz } from '../Raiz'
import { criarRoteador, destinoSeguro } from '../roteador'

const API = '*/api/v1'
const ORGANIZACAO = { id: 'org-1', nome: 'Igreja Central' }

const rotasFicticias = coletarRotas({
  './rotas/Lideranca.tsx': {
    caminho: 'lideranca',
    menu: { rotulo: 'Liderança', ordem: 2, exige: 'lideranca' },
    carregar: async () => ({ default: () => <h1>Painel do líder</h1> }),
  },
  './rotas/Escala.tsx': {
    caminho: 'escalas',
    menu: { rotulo: 'Escala', ordem: 1 },
    carregar: async () => ({ default: () => <h1>Minhas escalas</h1> }),
  },
  './rotas/Detalhe.tsx': { caminho: 'escalas/$escala', carregar: async () => ({ default: () => <h1>Escala do dia</h1> }) },
})

function me(dados: object = {}) {
  return {
    data: {
      conta: { id: 'conta-1', email: 'ana@exemplo.test', email_verificado: true, celular: null, celular_verificado: false },
      organizacao_ativa: ORGANIZACAO,
      organizacoes: [ORGANIZACAO],
      lideranca: { ministerios_liderados: [], ministerios_que_monta: [] },
      dois_fatores: { canal: null, obrigatorio: false },
      ...dados,
    },
  }
}

/** API com sessão que abre no login; `clientes` guarda o `X-Cliente` de cada pedido. */
function simularApi({ logado, dados = {} }: { logado: boolean; dados?: object }) {
  const estado = { logado, entrada: undefined as unknown, clientes: new Set<string | null>() }
  servidor.use(
    http.get('*/sanctum/csrf-cookie', () => new HttpResponse(null, { status: 204 })),
    http.get(`${API}/me`, ({ request }) => {
      estado.clientes.add(request.headers.get('X-Cliente'))
      return estado.logado ? HttpResponse.json(me(dados)) : HttpResponse.json({ message: 'Unauthenticated.' }, { status: 401 })
    }),
    http.post(`${API}/auth/login`, async ({ request }) => {
      estado.entrada = ((await request.json()) as { entrada: unknown }).entrada
      estado.logado = true
      return new HttpResponse(null, { status: 204 })
    }),
    http.get(`${API}/membro/sessao`, () =>
      HttpResponse.json({ data: { pessoa: { id: 'p-1' }, organizacao: { ...ORGANIZACAO, cor_primaria: '#0B5A8A' } } }),
    ),
    http.get(`${API}/conta/pedidos-vinculo`, () => HttpResponse.json({ data: [] })),
  )
  return estado
}

function renderizar(caminho: string, rotas?: readonly RotaDeEscalas[]) {
  const roteador = criarRoteador(createMemoryHistory({ initialEntries: [caminho] }), rotas)
  render(<Raiz roteador={roteador} i18n={i18nMembro} clienteConsulta={criarClienteConsulta()} />)
  return roteador
}

const menu = () => screen.findByRole('navigation', { name: 'Navegação principal' })

describe('entrada membro', () => {
  it('abre a área do membro com o nome e a cor da organização', async () => {
    const estado = simularApi({ logado: true })
    renderizar('/membro')

    expect(await screen.findByText('Igreja Central')).toBeInTheDocument()
    await waitFor(() => {
      const estilos = [...document.querySelectorAll('style')].map((estilo) => estilo.textContent).join('')
      expect(estilos.toUpperCase()).toContain('#0B5A8A')
    })
    expect([...estado.clientes].every((cliente) => cliente?.startsWith('membro@'))).toBe(true)
  })

  it.each([
    ['com a rota declarada', rotasFicticias],
    ['sem a rota declarada', []],
  ])('sem sessão, a rota profunda leva ao login e volta ao destino (%s)', async (_caso, rotas) => {
    const estado = simularApi({ logado: false })
    const roteador = renderizar('/membro/escalas/123', rotas)
    const usuario = userEvent.setup()

    await usuario.type(await screen.findByLabelText('E-mail ou celular'), 'ana@exemplo.test')
    expect(roteador.state.location.pathname).toBe('/login')
    await usuario.type(screen.getByLabelText('Senha'), 'senha-correta-123')
    await usuario.click(screen.getByRole('button', { name: 'Entrar' }))

    await waitFor(() => expect(roteador.state.location.pathname).toBe('/escalas/123'), { timeout: 5000 })
    expect(await screen.findByRole('heading', { name: rotas.length ? 'Escala do dia' : 'Página não encontrada' })).toBeInTheDocument()
    expect(estado.entrada).toBe('membro')
  })

  it('só volta para caminhos da própria entrada', () => {
    expect(destinoSeguro('/escalas/123?dia=1')).toBe('/escalas/123?dia=1')
    for (const ruim of [undefined, '', 'https://outro.test', '//outro.test', '/\\outro.test', '/login', '/login?voltar=/x']) {
      expect(destinoSeguro(ruim)).toBe('/')
    }
  })

  it('monta o menu pelas rotas da feature Escalas, na ordem declarada', async () => {
    simularApi({ logado: true, dados: { lideranca: { ministerios_liderados: ['m-1'], ministerios_que_monta: ['m-1'] } } })
    renderizar('/membro', rotasFicticias)

    const links = within(await menu()).getAllByRole('link')
    expect(links.map((link) => link.textContent)).toEqual(['Início', 'Escala', 'Liderança'])
    await userEvent.setup().click(screen.getByRole('link', { name: 'Escala' }))
    expect(await screen.findByRole('heading', { name: 'Minhas escalas' })).toBeInTheDocument()
  })

  it('"Liderança" só aparece para quem lidera ou monta escala', async () => {
    simularApi({ logado: true })
    renderizar('/membro', rotasFicticias)

    expect(within(await menu()).getByRole('link', { name: 'Escala' })).toBeInTheDocument()
    expect(screen.queryByRole('link', { name: 'Liderança' })).not.toBeInTheDocument()
  })

  it('sem vínculo, mostra o pedido à igreja e nenhuma opção de escala, nem pelo endereço', async () => {
    simularApi({ logado: true, dados: { organizacao_ativa: null, organizacoes: [] } })
    renderizar('/membro/escalas', rotasFicticias)

    expect(await screen.findByRole('heading', { name: 'Encontre a sua igreja' })).toBeInTheDocument()
    expect(screen.queryByRole('link', { name: 'Escala' })).not.toBeInTheDocument()
    expect(screen.queryByRole('heading', { name: 'Minhas escalas' })).not.toBeInTheDocument()
  })

  it('com o pedido pendente, mostra que aguarda a secretaria e o menu não tem "Escala"', async () => {
    const conta = { id: 'conta-1', email: 'ana@exemplo.test', email_verificado: false, celular: null, celular_verificado: false }
    simularApi({ logado: true, dados: { conta, organizacao_ativa: null, organizacoes: [] } })
    servidor.use(
      http.get(`${API}/conta/pedidos-vinculo`, () =>
        HttpResponse.json({ data: [{ id: 'ped-1', igreja: ORGANIZACAO, estado: 'pendente', motivo: null }] }),
      ),
    )
    renderizar('/membro', rotasFicticias)

    expect(await screen.findByRole('heading', { name: 'Aguardando a secretaria' })).toBeInTheDocument()
    expect(screen.queryByRole('link', { name: 'Escala' })).not.toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Confirmar agora' })).toBeInTheDocument()
  })

  it('acesso revogado no meio da sessão volta ao pedido de vínculo', async () => {
    simularApi({ logado: true })
    servidor.use(http.get(`${API}/membro/sessao`, () => HttpResponse.json({ codigo: 'sem_acesso_membro' }, { status: 403 })))
    renderizar('/membro/escalas', rotasFicticias)

    expect(await screen.findByRole('heading', { name: 'Encontre a sua igreja' })).toBeInTheDocument()
  })

  it('com mais de uma organização, pede a escolha antes de abrir', async () => {
    const outra = { id: 'org-2', nome: 'Igreja do Norte' }
    let ativa: object | null = null
    simularApi({ logado: true })
    servidor.use(
      http.get(`${API}/me`, () => HttpResponse.json(me({ organizacao_ativa: ativa, organizacoes: [ORGANIZACAO, outra] }))),
      http.put(`${API}/me/organizacao-ativa`, () => {
        ativa = ORGANIZACAO
        return new HttpResponse(null, { status: 204 })
      }),
    )
    renderizar('/membro', rotasFicticias)

    await userEvent.setup().click(await screen.findByRole('button', { name: 'Igreja Central' }))
    expect(within(await menu()).getByRole('link', { name: 'Escala' })).toBeInTheDocument()
  })

  it('tem página própria no build e no servidor de desenvolvimento', () => {
    expect(readFileSync('membro.html', 'utf8')).toContain('/src/app/membro/main.tsx')
    expect(readFileSync('../compose.yaml', 'utf8')).toContain('./web/membro.html:/app/web/membro.html')
  })
})
