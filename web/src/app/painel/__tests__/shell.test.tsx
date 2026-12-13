// OIK-SPEC-0001 T-51 (CA-42): shell do painel — pular ao conteúdo, menu por capacidades,
// navegação estreita com Esc e item ativo anunciado.
import { createMemoryHistory } from '@tanstack/react-router'
import { render, screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { http, HttpResponse } from 'msw/http'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { servidor } from '../../../test/servidor'
import { criarClienteConsulta } from '../clienteConsulta'
import { i18nPainel } from '../i18n'
import { itensVisiveis } from '../Navegacao'
import { Raiz } from '../Raiz'
import { criarRoteador } from '../roteador'

const matchMediaOriginal = window.matchMedia

/** jsdom não mede tela: `larga` decide se a consulta `min-width` casa. */
function definirTela(larga: boolean): void {
  window.matchMedia = ((consulta: string) => ({
    matches: larga && consulta.includes('min-width'),
    media: consulta,
    onchange: null,
    addEventListener: () => undefined,
    removeEventListener: () => undefined,
    addListener: () => undefined,
    removeListener: () => undefined,
    dispatchEvent: () => false,
  })) as typeof window.matchMedia
}

function responderMe(permissoes: string[]): void {
  servidor.use(
    http.get('*/api/v1/me', () =>
      HttpResponse.json({
        data: {
          conta: { id: 'c1' },
          organizacao_ativa: { id: 'o1', nome: 'Igreja Central' },
          organizacoes: [],
          autorizacao: { capacidades: permissoes.map((permissao) => ({ permissao, escopo_tipo: 'organizacao', escopo_ids: [] })) },
          elevacao: { ativa: false, expira_em: null },
          dois_fatores: { canal: null, obrigatorio: false },
        },
      }),
    ),
    http.get('*/api/v1/painel/organizacao', () => HttpResponse.json({ data: { cor_primaria: null } })),
    http.get('*/api/v1/avisos/resumo-operacional', () => HttpResponse.json({
      data: {
        gerado_em: '2026-12-07T12:00:00Z',
        alcance: { tipo: 'organizacao', id: 1 },
        indicadores: [],
        avisos_de_disponibilidade: [],
      },
    })),
  )
}

function abrir(caminho: string): void {
  const roteador = criarRoteador(createMemoryHistory({ initialEntries: [caminho] }))
  render(<Raiz roteador={roteador} i18n={i18nPainel} clienteConsulta={criarClienteConsulta()} />)
}

afterEach(() => {
  window.matchMedia = matchMediaOriginal
})

describe('Shell do painel', () => {
  it('mostra áreas compostas quando existe qualquer capacidade relevante', () => {
    const chaves = (permissoes: string[]) => itensVisiveis((permissao) => permissoes.includes(permissao)).map((item) => item.chave)
    expect(chaves(['transferencias.aprovar'])).toContain('operacoes')
    expect(chaves(['igrejas.gerir'])).toContain('configuracao')
  })

  it('o primeiro Tab leva a "Ir para o conteúdo" e o Enter move o foco para o main', async () => {
    definirTela(true)
    responderMe([])
    const usuario = userEvent.setup()
    abrir('/painel/')
    await screen.findByRole('heading', { name: 'Resumo de hoje' }, { timeout: 5000 })

    await usuario.tab()
    expect(screen.getByRole('link', { name: 'Ir para o conteúdo' })).toHaveFocus()
    await usuario.keyboard('{Enter}')

    expect(screen.getByRole('main')).toHaveFocus()
  })

  it('monta o menu pelas capacidades do /me e nega o acesso direto à Auditoria sem auditoria.ver', async () => {
    definirTela(true)
    responderMe(['pessoas.ver'])
    abrir('/painel/auditoria')

    expect(await screen.findByText('Você não tem acesso a esta área')).toBeInTheDocument()
    const menu = screen.getByRole('navigation', { name: 'Menu do painel' })
    expect(menu).toHaveTextContent('Início')
    expect(menu).not.toHaveTextContent('Auditoria')
  })

  it('mostra o item Auditoria com auditoria.ver', async () => {
    definirTela(true)
    responderMe(['auditoria.ver'])
    abrir('/painel/auditoria')

    expect(await screen.findByRole('link', { name: 'Auditoria' })).toBeInTheDocument()
    expect(screen.queryByText('Você não tem acesso a esta área')).not.toBeInTheDocument()
  })

  it('em tela estreita o menu abre por botão com rótulo e fecha com Esc devolvendo o foco', async () => {
    definirTela(false)
    responderMe(['auditoria.ver'])
    const usuario = userEvent.setup()
    abrir('/painel/')
    await screen.findByRole('heading', { name: 'Resumo de hoje' }, { timeout: 5000 })
    expect(screen.queryByRole('navigation', { name: 'Menu do painel' })).not.toBeInTheDocument()

    const botao = screen.getByRole('button', { name: 'Abrir menu' })
    await usuario.click(botao)
    expect(await screen.findByRole('navigation', { name: 'Menu do painel' })).toBeInTheDocument()

    await usuario.keyboard('{Escape}')
    await waitFor(() => expect(screen.queryByRole('navigation', { name: 'Menu do painel' })).not.toBeInTheDocument())
    expect(botao).toHaveFocus()
  })

  it('troca o tema pelo seletor do cabeçalho e guarda a escolha no navegador', async () => {
    definirTela(true)
    responderMe([])
    const usuario = userEvent.setup()
    abrir('/painel/')
    await screen.findByRole('heading', { name: 'Resumo de hoje' }, { timeout: 5000 })

    await usuario.click(screen.getByRole('button', { name: 'Tema de cores: Sistema. Trocar' }))
    await usuario.click(await screen.findByRole('menuitemradio', { name: 'Escuro' }))

    await waitFor(() => expect(document.documentElement).toHaveAttribute('data-tema', 'dark'))
    expect(window.localStorage.getItem('oikora-tema')).toBe('dark')
    expect(screen.getByRole('button', { name: 'Tema de cores: Escuro. Trocar' })).toBeInTheDocument()
    window.localStorage.removeItem('oikora-tema')
  })

  it('anuncia o item ativo com aria-current=page', async () => {
    definirTela(true)
    responderMe(['auditoria.ver'])
    abrir('/painel/auditoria')

    expect(await screen.findByRole('link', { name: 'Auditoria' })).toHaveAttribute('aria-current', 'page')
    expect(screen.getByRole('link', { name: 'Início' })).not.toHaveAttribute('aria-current')
  })
  it('o botão Sair encerra a sessão na API e volta ao login', async () => {
    definirTela(true)
    responderMe([])
    let saiu = 0
    servidor.use(
      http.post('*/api/v1/auth/logout', () => {
        saiu += 1
        return new HttpResponse(null, { status: 204 })
      }),
    )
    const original = window.location
    const ir = vi.fn()
    Object.defineProperty(window, 'location', { configurable: true, value: { ...original, assign: ir } })
    try {
      const usuario = userEvent.setup()
      abrir('/painel/')
      await screen.findByRole('heading', { name: 'Painel da igreja' }, { timeout: 5000 })

      await usuario.click(screen.getByRole('button', { name: 'Sair do painel' }))

      await waitFor(() => expect(ir).toHaveBeenCalledWith('/painel/login'))
      expect(saiu).toBe(1)
    } finally {
      Object.defineProperty(window, 'location', { configurable: true, value: original })
    }
  })
})
