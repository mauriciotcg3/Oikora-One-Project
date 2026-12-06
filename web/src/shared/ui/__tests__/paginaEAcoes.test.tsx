import Button from '@mui/material/Button'
import { screen, within } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { renderizarComProvedores } from '../../../test/renderizar'
import { PaginaDoPainel } from '../PaginaDoPainel'

describe('PaginaDoPainel e GrupoDeAcoes', () => {
  it('associa um unico titulo e a descricao ao conteudo da pagina', () => {
    renderizarComProvedores(
      <PaginaDoPainel titulo="Pessoas" descricao="Consulte e cuide das pessoas.">
        <p>Conteudo</p>
      </PaginaDoPainel>,
      {},
    )

    const pagina = screen.getByRole('region', { name: 'Pessoas' })
    expect(within(pagina).getAllByRole('heading', { level: 1 })).toHaveLength(1)
    expect(pagina).toHaveAccessibleDescription('Consulte e cuide das pessoas.')
  })

  it('preserva a ordem e os nomes das acoes em um grupo responsivo', () => {
    renderizarComProvedores(
      <PaginaDoPainel
        titulo="Pessoas"
        rotuloAcoes="Acoes da pagina"
        acoes={
          <>
            <Button variant="contained">Cadastrar pessoa</Button>
            <Button variant="outlined">Exportar lista</Button>
          </>
        }
      >
        <p>Conteudo</p>
      </PaginaDoPainel>,
      {},
    )

    const grupo = screen.getByRole('group', { name: 'Acoes da pagina' })
    expect(within(grupo).getAllByRole('button').map((botao) => botao.textContent)).toEqual(['Cadastrar pessoa', 'Exportar lista'])
  })
})
