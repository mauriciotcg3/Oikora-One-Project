import Button from '@mui/material/Button'
import { screen, within } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { renderizarComProvedores } from '../../../test/renderizar'
import { IndicadorOperacional } from '../IndicadorOperacional'
import { RegiaoDePrioridades } from '../RegiaoDePrioridades'

describe('indicadores operacionais', () => {
  it('explica valor, criterio, referencia e oferece uma acao nomeada', () => {
    renderizarComProvedores(
      <IndicadorOperacional
        rotulo="Cadastros incompletos"
        valor="12"
        criterio="Pessoas sem telefone ou e-mail"
        referencia="Atualizado agora"
        acao={<Button>Revisar cadastros</Button>}
      />,
      {},
    )

    const indicador = screen.getByRole('group', { name: 'Cadastros incompletos' })
    expect(indicador).toHaveTextContent('12')
    expect(indicador).toHaveTextContent('Pessoas sem telefone ou e-mail')
    expect(indicador).toHaveTextContent('Atualizado agora')
    expect(within(indicador).getByRole('button', { name: 'Revisar cadastros' })).toBeInTheDocument()
  })

  it('nunca transforma indisponibilidade em zero e torna a prioridade textual', () => {
    renderizarComProvedores(
      <RegiaoDePrioridades
        titulo="Prioridades"
        prioridades={[
          {
            id: 'avisos',
            titulo: 'Avisos pendentes',
            descricao: 'Ha mensagens aguardando envio.',
            prioridade: 'alta',
            indicador: <IndicadorOperacional rotulo="Mensagens" indisponivel="Dados indisponiveis" criterio="Fila de avisos" />,
          },
        ]}
      />,
      {},
    )

    expect(screen.getByText('Prioridade alta')).toBeInTheDocument()
    const indicador = screen.getByRole('group', { name: 'Mensagens' })
    expect(indicador).toHaveTextContent('Dados indisponiveis')
    expect(indicador).not.toHaveTextContent('0')
  })
})
