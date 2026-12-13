import { screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it } from 'vitest'
import { renderizarNaRota } from '../../../test/renderizar'
import { FiltrosNaUrl, type CampoDeFiltro } from '../FiltrosNaUrl'

const CAMPOS: CampoDeFiltro[] = [
  { chave: 'busca', rotulo: 'Buscar' },
  { chave: 'situacao', rotulo: 'Situacao', opcoes: [{ valor: 'ativa', rotulo: 'Ativa' }] },
]

describe('contrato de filtros', () => {
  it('identifica filtros ativos e aplica por Enter voltando a primeira pagina', async () => {
    const usuario = userEvent.setup()
    const { roteador } = renderizarNaRota(
      <FiltrosNaUrl campos={CAMPOS} rotuloGrupo="Filtros" rotuloTodos="Todas" />,
      {},
      '/?situacao=ativa&pagina=3',
    )

    expect(await screen.findByRole('status', { name: 'Filtros ativos' })).toHaveTextContent('Situacao: Ativa')
    const busca = screen.getByLabelText('Buscar')
    await usuario.type(busca, 'Ana{Enter}')

    await waitFor(() => expect(roteador.state.location.search).toEqual({ situacao: 'ativa', busca: 'Ana' }))
    expect(screen.getByRole('button', { name: 'Aplicar filtros' })).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Limpar filtros' })).toBeInTheDocument()
  })

  it('limpa filtros aplicados e mantem os demais parametros da URL', async () => {
    const usuario = userEvent.setup()
    const { roteador } = renderizarNaRota(
      <FiltrosNaUrl campos={CAMPOS} rotuloGrupo="Filtros" rotuloTodos="Todas" />,
      {},
      '/?situacao=ativa&ordenacao=nome&pagina=2',
    )

    await usuario.click(await screen.findByRole('button', { name: 'Limpar filtros' }))
    await waitFor(() => expect(roteador.state.location.search).toEqual({ ordenacao: 'nome' }))
  })
})
