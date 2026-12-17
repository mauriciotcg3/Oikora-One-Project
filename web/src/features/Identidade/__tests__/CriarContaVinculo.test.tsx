// OIK-SPEC-0006 T-11, caso 3: criar conta → buscar a igreja → enviar o pedido (OIK-ADR-0003 §4, §6).
import { screen, waitFor } from '@testing-library/react'
import userEvent, { type UserEvent } from '@testing-library/user-event'
import { http, HttpResponse } from 'msw/http'
import { describe, expect, it, vi } from 'vitest'
import { renderizarComProvedores } from '../../../test/renderizar'
import { servidor } from '../../../test/servidor'
import { carregarPaginaCriarConta, carregarPaginaPedidoVinculo, identidadePtBR } from '../index'

const { PaginaCriarConta } = await carregarPaginaCriarConta()
const { PaginaPedidoVinculo } = await carregarPaginaPedidoVinculo()

const API = '*/api/v1'
const csrf = http.get('*/sanctum/csrf-cookie', () => new HttpResponse(null, { status: 204 }))
const semPedidos = http.get(`${API}/conta/pedidos-vinculo`, () => HttpResponse.json({ data: [] }))
const IGREJA = { id: '0193a1b2-0000-7000-8000-000000000001', nome: 'Igreja Central', cidade: 'Campinas' }
const pedido = (dados: object = {}) => ({
  id: 'ped-1', igreja: { id: IGREJA.id, nome: IGREJA.nome }, estado: 'pendente', motivo: null, pedido_em: '2026-12-10T10:00:00Z', decidido_em: null, ...dados,
})

function renderizarConta() {
  const aoConcluir = vi.fn<() => void>()
  renderizarComProvedores(<PaginaCriarConta aoConcluir={aoConcluir} aoEntrar={() => undefined} />, { identidade: identidadePtBR })
  return { usuario: userEvent.setup(), aoConcluir }
}

async function preencherConta(usuario: UserEvent, contato: string, senha = 'senha-bem-forte-9', repetida = senha): Promise<void> {
  await usuario.type(screen.getByLabelText('E-mail ou celular'), contato)
  await usuario.type(screen.getByLabelText('Senha'), senha)
  await usuario.type(screen.getByLabelText('Repita a senha'), repetida)
  await usuario.click(screen.getByRole('button', { name: 'Criar conta' }))
}

describe('Criar conta', () => {
  it('cria com o contato normalizado e confirma o código recebido', async () => {
    const corpos: unknown[] = []
    servidor.use(
      csrf,
      http.post(`${API}/auth/contas`, async ({ request }) => {
        corpos.push(await request.json())
        return HttpResponse.json({ data: { contato: 'celular' } }, { status: 201 })
      }),
      http.post(`${API}/conta/verificacao/celular/confirmar`, async ({ request }) => {
        corpos.push(await request.json())
        return new HttpResponse(null, { status: 204 })
      }),
    )
    const { usuario, aoConcluir } = renderizarConta()

    await preencherConta(usuario, '11987654321')
    await screen.findByRole('heading', { name: 'Confirme seu contato' })
    await usuario.click(screen.getByLabelText('Dígito 1'))
    await usuario.paste('123456')

    await waitFor(() => expect(aoConcluir).toHaveBeenCalledOnce())
    expect(corpos).toEqual([
      { contato: '+5511987654321', senha: 'senha-bem-forte-9', senha_confirmation: 'senha-bem-forte-9' },
      { codigo: '123456' },
    ])
  })

  it('dá para confirmar o contato depois', async () => {
    servidor.use(csrf, http.post(`${API}/auth/contas`, () => HttpResponse.json({ data: { contato: 'email' } }, { status: 201 })))
    const { usuario, aoConcluir } = renderizarConta()

    await preencherConta(usuario, 'Ana@Exemplo.test')
    await usuario.click(await screen.findByRole('button', { name: 'Confirmar depois' }))

    expect(aoConcluir).toHaveBeenCalledOnce()
  })

  it('valida antes de enviar', async () => {
    const { usuario } = renderizarConta()

    await preencherConta(usuario, 'ana@exemplo.test', 'curta', 'outra')

    expect(await screen.findByText('A senha precisa de pelo menos 8 caracteres.')).toBeInTheDocument()
    expect(screen.getByText('As senhas não são iguais.')).toBeInTheDocument()
  })

  it.each([
    [422, { errors: { contato: ['conta_nao_criada'] } }, /Não foi possível criar a conta com esse contato/],
    [422, { errors: { senha: ['The given senha has appeared in a data leak.'] } }, /Escolha outra senha/],
    [429, { codigo: 'muitas_tentativas' }, /Foram muitas tentativas seguidas/],
  ])('recusa %i mostra o que fazer, sem repetir o texto do servidor', async (status, corpo, mensagem) => {
    servidor.use(csrf, http.post(`${API}/auth/contas`, () => HttpResponse.json(corpo, { status })))
    const { usuario, aoConcluir } = renderizarConta()

    await preencherConta(usuario, 'ana@exemplo.test')

    expect(await screen.findByText(mensagem)).toBeInTheDocument()
    expect(aoConcluir).not.toHaveBeenCalled()
  })
})

describe('Pedido de vínculo', () => {
  const renderizarPedido = () => {
    renderizarComProvedores(<PaginaPedidoVinculo aoVincular={() => undefined} />, { identidade: identidadePtBR })
    return userEvent.setup()
  }

  it('busca a igreja, envia o pedido e mostra que aguarda a secretaria', async () => {
    const enviados: unknown[] = []
    servidor.use(
      http.get(`${API}/conta/pedidos-vinculo`, () => HttpResponse.json({ data: enviados.length ? [pedido()] : [] })),
      http.get(`${API}/igrejas/busca`, ({ request }) =>
        HttpResponse.json({ data: new URL(request.url).searchParams.get('q') === 'central' ? [IGREJA] : [] }),
      ),
      http.post(`${API}/conta/pedidos-vinculo`, async ({ request }) => {
        enviados.push(await request.json())
        return HttpResponse.json({ data: pedido() }, { status: 201 })
      }),
    )
    const usuario = renderizarPedido()

    await usuario.type(await screen.findByLabelText('Nome ou cidade da igreja'), 'central')
    await usuario.click(screen.getByRole('button', { name: 'Buscar' }))
    await usuario.click(await screen.findByRole('radio', { name: /Igreja Central/ }))
    await usuario.type(screen.getByLabelText('Seu nome completo'), 'Ana Souza')
    await usuario.type(screen.getByLabelText('Data de nascimento'), '1995-01-10')
    await usuario.click(screen.getByRole('button', { name: 'Enviar pedido' }))

    expect(await screen.findByRole('heading', { name: 'Aguardando a secretaria' })).toBeInTheDocument()
    expect(screen.getByText(/Igreja Central/)).toBeInTheDocument()
    expect(enviados).toEqual([{ igreja: IGREJA.id, nome: 'Ana Souza', nascimento: '1995-01-10' }])
  })

  it('avisa quando a busca não encontra e quando faltam dados', async () => {
    servidor.use(semPedidos, http.get(`${API}/igrejas/busca`, () => HttpResponse.json({ data: [] })))
    const usuario = renderizarPedido()

    await usuario.type(await screen.findByLabelText('Nome ou cidade da igreja'), 'xy')
    await usuario.click(screen.getByRole('button', { name: 'Buscar' }))
    expect(await screen.findByText('Digite pelo menos 3 letras.')).toBeInTheDocument()

    await usuario.type(screen.getByLabelText('Nome ou cidade da igreja'), 'z')
    await usuario.click(screen.getByRole('button', { name: 'Buscar' }))
    expect(await screen.findByText(/Nenhuma igreja encontrada/)).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Enviar pedido' })).not.toBeInTheDocument()
  })

  it('pedido recusado mostra o motivo e deixa pedir de novo', async () => {
    servidor.use(
      http.get(`${API}/conta/pedidos-vinculo`, () => HttpResponse.json({ data: [pedido({ estado: 'recusado', motivo: 'Procure a secretaria no domingo.' })] })),
    )
    renderizarPedido()

    expect(await screen.findByText(/Procure a secretaria no domingo/)).toBeInTheDocument()
    expect(screen.getByLabelText('Nome ou cidade da igreja')).toBeInTheDocument()
  })
})
