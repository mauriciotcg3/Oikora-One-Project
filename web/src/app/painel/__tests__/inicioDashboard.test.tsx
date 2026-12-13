import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { http, HttpResponse } from 'msw/http'
import { describe, expect, it, onTestFinished } from 'vitest'
import { identidadePtBR } from '../../../features/Identidade'
import { configurarSessao } from '../../../shared/http'
import { renderizarNaRota } from '../../../test/renderizar'
import { servidor } from '../../../test/servidor'
import { InicioPainel } from '../InicioPainel'
import { painelPtBR } from '../i18n/pt-BR'

const API = '*/api/v1'
const recursos = { painel: painelPtBR, identidade: identidadePtBR }

interface IndicadorFake {
  chave: string
  rotulo: string
  valor: number
  criterio: string
  referencia_temporal: string
  prioridade: 'informacao' | 'acao'
  destino: string
}

const indicador = (dados: Partial<IndicadorFake> & Pick<IndicadorFake, 'chave' | 'rotulo'>): IndicadorFake => ({
  valor: 1,
  criterio: 'Registros no alcance atual',
  referencia_temporal: '2026-12-07T12:00:00Z',
  prioridade: 'informacao',
  destino: '/pessoas',
  ...dados,
})

function resumo(indicadores: IndicadorFake[]) {
  return {
    data: {
      gerado_em: '2026-12-07T12:00:00Z',
      alcance: { tipo: 'organizacao', id: 1 },
      indicadores,
      avisos_de_disponibilidade: [],
    },
  }
}

function responderMe(permissoes: string[], organizacoes = [{ id: 'org-1', nome: 'Igreja Central' }]): void {
  servidor.use(
    http.get(`${API}/me`, () => HttpResponse.json({
      data: {
        organizacao_ativa: organizacoes[0] ?? null,
        organizacoes,
        autorizacao: { capacidades: permissoes.map((permissao) => ({ permissao })) },
        dois_fatores: { canal: null, obrigatorio: false },
      },
    })),
  )
}

describe('dashboard operacional do início', () => {
  it('carrega módulos em paralelo, mantém a falha isolada e transforma dados em um resumo acionável', async () => {
    responderMe(['pessoas.ver', 'permissoes.solicitacoes.aprovar'])
    const iniciadas: string[] = []
    let liberarPessoas!: () => void
    const pessoasPendente = new Promise<void>((resolve) => { liberarPessoas = resolve })

    servidor.use(
      http.get(`${API}/painel/pessoas/resumo-operacional`, async () => {
        iniciadas.push('pessoas')
        await pessoasPendente
        return HttpResponse.json(resumo([
          indicador({ chave: 'pessoas_ativas', rotulo: 'Pessoas ativas', valor: 42, destino: '/pessoas?situacao=ativa' }),
          indicador({
            chave: 'fichas_incompletas',
            rotulo: 'Fichas incompletas',
            valor: 6,
            prioridade: 'acao',
            destino: '/pessoas?ficha_incompleta=1',
          }),
        ]))
      }),
      http.get(`${API}/avisos/resumo-operacional`, () => {
        iniciadas.push('avisos')
        return HttpResponse.json(resumo([
          indicador({
            chave: 'avisos_acionaveis',
            rotulo: 'Avisos com ação disponível',
            valor: 3,
            criterio: 'Avisos não lidos com destino consultável',
            prioridade: 'acao',
            destino: '/avisos?nao_lidos=1',
          }),
          indicador({ chave: 'avisos_nao_lidos', rotulo: 'Avisos não lidos', valor: 5, destino: '/avisos?nao_lidos=1' }),
        ]))
      }),
      http.get(`${API}/painel/autorizacao/solicitacoes/resumo-operacional`, () => {
        iniciadas.push('autorizacao')
        return HttpResponse.json({ codigo: 'indisponivel', request_id: 'req-dashboard' }, { status: 503 })
      }),
    )

    renderizarNaRota(<InicioPainel />, recursos)

    expect(await screen.findByRole('listitem', { name: 'Avisos com ação disponível' }, { timeout: 5000 })).toHaveTextContent('3')
    expect(iniciadas).toEqual(expect.arrayContaining(['pessoas', 'avisos', 'autorizacao']))
    expect(screen.getByRole('alert')).toHaveTextContent('Solicitações estão indisponíveis')
    expect(screen.getByRole('alert')).not.toHaveTextContent('0')

    liberarPessoas()
    expect(await screen.findByRole('group', { name: 'Pessoas acompanhadas' })).toHaveTextContent('42')
    expect(screen.getByRole('status')).toHaveTextContent('2 frentes precisam de atenção')

    const prioridade = screen.getByRole('heading', { name: 'Ações recomendadas' })
    const acompanhamento = screen.getByRole('heading', { name: 'Sinais da operação' })
    expect(prioridade.compareDocumentPosition(acompanhamento) & Node.DOCUMENT_POSITION_FOLLOWING).toBeTruthy()

    const avisos = screen.getByRole('listitem', { name: 'Avisos com ação disponível' })
    expect(avisos).toHaveTextContent('Há recados com um próximo passo disponível.')
    expect(within(avisos).getByRole('link', { name: 'Abrir avisos' })).toHaveAttribute('href', expect.stringContaining('/avisos'))
    expect(screen.queryByText('2026-12-07T12:00:00Z')).not.toBeInTheDocument()
    expect(screen.queryByText('Critério')).not.toBeInTheDocument()
  })

  it('não consulta nem mostra regiões sem a capacidade correspondente', async () => {
    responderMe([])
    const consultadas: string[] = []
    servidor.use(
      http.get(`${API}/painel/pessoas/resumo-operacional`, () => {
        consultadas.push('pessoas')
        return HttpResponse.json(resumo([]))
      }),
      http.get(`${API}/painel/autorizacao/solicitacoes/resumo-operacional`, () => {
        consultadas.push('autorizacao')
        return HttpResponse.json(resumo([]))
      }),
      http.get(`${API}/avisos/resumo-operacional`, () => HttpResponse.json(resumo([
        indicador({ chave: 'avisos_nao_lidos', rotulo: 'Avisos não lidos', valor: 0, destino: '/avisos?nao_lidos=1' }),
      ]))),
    )

    renderizarNaRota(<InicioPainel />, recursos)

    expect(await screen.findByRole('group', { name: 'Avisos para ler' })).toHaveTextContent('0')
    expect(screen.getByRole('status')).toHaveTextContent('Tudo em dia nas áreas disponíveis')
    expect(consultadas).toEqual([])
    expect(screen.queryByText('Pessoas ativas')).not.toBeInTheDocument()
    expect(screen.queryByText('Solicitações pendentes')).not.toBeInTheDocument()
  })

  it('não apresenta falta de autorização para solicitações como indisponibilidade', async () => {
    responderMe(['permissoes.solicitacoes.aprovar'])
    servidor.use(
      http.get(`${API}/avisos/resumo-operacional`, () => HttpResponse.json(resumo([]))),
      http.get(`${API}/painel/autorizacao/solicitacoes/resumo-operacional`, () => HttpResponse.json({
        data: {
          ...resumo([]).data,
          avisos_de_disponibilidade: [{
            codigo: 'solicitacoes_nao_autorizado',
            mensagem: 'Os indicadores de solicitações não estão disponíveis para o ator atual.',
          }],
        },
      })),
    )

    renderizarNaRota(<InicioPainel />, recursos)

    expect(await screen.findByRole('status')).toHaveTextContent('Tudo em dia nas áreas disponíveis')
    expect(screen.queryByText('Solicitações têm informações indisponíveis')).not.toBeInTheDocument()
    expect(screen.queryByText('Os indicadores de solicitações não estão disponíveis para o ator atual.')).not.toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Tentar de novo' })).not.toBeInTheDocument()
  })

  it('separa o cache por organização e preserva a ordem dos links pelo teclado', async () => {
    const usuario = userEvent.setup()
    let ativa = { id: 'org-1', nome: 'Igreja Central' }
    const organizacoes = [ativa, { id: 'org-2', nome: 'Igreja Norte' }]
    const cabecalhos: string[] = []
    const desfazerSessao = configurarSessao({ organizacaoEsperada: () => ativa.id })
    onTestFinished(desfazerSessao)

    servidor.use(
      http.get(`${API}/me`, () => HttpResponse.json({
        data: {
          organizacao_ativa: ativa,
          organizacoes,
          autorizacao: { capacidades: [{ permissao: 'pessoas.ver' }] },
          dois_fatores: { canal: null, obrigatorio: false },
        },
      })),
      http.put(`${API}/me/organizacao-ativa`, async ({ request }) => {
        const corpo = await request.json() as { organizacao: string }
        ativa = organizacoes.find((organizacao) => organizacao.id === corpo.organizacao) ?? ativa
        return new HttpResponse(null, { status: 204 })
      }),
      http.get(`${API}/painel/pessoas/resumo-operacional`, ({ request }) => {
        const organizacao = request.headers.get('X-Organizacao-Esperada') ?? ''
        cabecalhos.push(organizacao)
        return HttpResponse.json(resumo([
          indicador({ chave: 'pessoas_ativas', rotulo: 'Pessoas ativas', valor: organizacao === 'org-2' ? 22 : 11 }),
        ]))
      }),
      http.get(`${API}/avisos/resumo-operacional`, () => HttpResponse.json(resumo([]))),
    )

    renderizarNaRota(<InicioPainel />, recursos)
    expect(await screen.findByRole('group', { name: 'Pessoas acompanhadas' })).toHaveTextContent('11')

    await usuario.click(screen.getByRole('combobox', { name: 'Organização' }))
    await usuario.click(screen.getByRole('option', { name: 'Igreja Norte' }))

    await waitFor(() => expect(screen.getByRole('group', { name: 'Pessoas acompanhadas' })).toHaveTextContent('22'))
    expect(cabecalhos).toEqual(expect.arrayContaining(['org-1', 'org-2']))

    // O menu leva um instante para fechar e devolver o foco; um Tab antes disso só fecha o menu.
    await waitFor(() => expect(screen.getByRole('combobox', { name: 'Organização' })).toHaveFocus())
    await usuario.tab()
    expect(screen.getByRole('link', { name: 'Ver pessoas' })).toHaveFocus()
  })
})
