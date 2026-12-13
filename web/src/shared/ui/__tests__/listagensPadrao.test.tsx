import { screen } from '@testing-library/react'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { renderizarComProvedores } from '../../../test/renderizar'
import { TabelaDeRegistros, type EstadoDaListagem, type TextosDaTabela } from '../TabelaDeRegistros'

const TEXTOS: TextosDaTabela = {
  linhasPorPagina: 'Linhas por pagina',
  exibindo: (de, ate, total) => `${de}-${ate} de ${total}`,
  paginaAnterior: 'Pagina anterior',
  proximaPagina: 'Proxima pagina',
  semLinhas: 'Nenhum registro',
}

function renderizar(estado?: EstadoDaListagem): void {
  renderizarComProvedores(
    <TabelaDeRegistros
      rotulo="Pessoas"
      colunas={[
        { chave: 'nome', rotulo: 'Nome', tipo: 'texto', valor: (linha) => linha.nome },
        { chave: 'total', rotulo: 'Total', tipo: 'numero', valor: (linha) => linha.total },
      ]}
      linhas={[{ id: '1', nome: 'Um nome muito longo que precisa quebrar sem invadir a acao', total: 12 }]}
      textoFalha="Falha"
      textoCarregando="Carregando pessoas"
      rotuloAbrir={(linha) => `Abrir ${linha.nome}`}
      textoAbrir="Abrir"
      aoAbrir={() => undefined}
      paginacao={{ pagina: 1, porPagina: 25, total: 1, aoMudar: () => undefined }}
      textos={TEXTOS}
      estado={estado}
    />,
    {},
  )
}

describe('contrato das listagens', () => {
  beforeEach(() => {
    window.matchMedia = ((consulta: string) => ({
      matches: consulta.includes('max-width'),
      media: consulta,
      onchange: null,
      addEventListener: vi.fn(),
      removeEventListener: vi.fn(),
      addListener: vi.fn(),
      removeListener: vi.fn(),
      dispatchEvent: () => false,
    })) as typeof window.matchMedia
  })

  it.each([
    [{ tipo: 'carregando', texto: 'Carregando pessoas' }, 'Carregando pessoas', 'status'],
    [{ tipo: 'atualizando', texto: 'Atualizando pessoas' }, 'Atualizando pessoas', 'status'],
    [{ tipo: 'vazio', titulo: 'Ainda nao ha pessoas', texto: 'Cadastre a primeira pessoa.' }, 'Ainda nao ha pessoas', 'heading'],
    [{ tipo: 'sem-resultados', titulo: 'Nenhum resultado', texto: 'Revise os filtros.' }, 'Nenhum resultado', 'heading'],
    [{ tipo: 'erro', titulo: 'Nao foi possivel carregar', texto: 'Tente novamente.' }, 'Nao foi possivel carregar', 'alert'],
  ] as const)('distingue o estado %s', (estado, texto, papel) => {
    renderizar(estado)
    expect(screen.getByRole(papel, papel === 'heading' ? { name: texto } : undefined)).toBeInTheDocument()
  })

  it('mantem nome, rotulos de coluna e acao textual no reflow estreito', () => {
    renderizar()
    expect(screen.getByRole('region', { name: 'Pessoas' })).toBeInTheDocument()
    expect(screen.getByText('Total')).toBeInTheDocument()
    expect(screen.getByRole('button', { name: /Abrir Um nome muito longo/ })).toHaveTextContent('Abrir')
  })
})
