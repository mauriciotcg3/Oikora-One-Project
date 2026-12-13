import { existsSync, readFileSync, readdirSync } from 'node:fs'
import { extname, resolve } from 'node:path'
import { describe, expect, it } from 'vitest'

const raiz = resolve(process.cwd(), '..')
const caminhoInventario = resolve(raiz, 'docs/ui/inventario-de-telas.md')
const caminhoPadrao = resolve(raiz, 'docs/ui/oikora-ui-standard.md')
const caminhoEvidencias = resolve(raiz, 'docs/spec/0005-padronizacao-completa-do-frontend/evidencias.md')
const caminhoPublicApi = resolve(process.cwd(), 'src/shared/ui/index.ts')
const caminhoGaleria = resolve(process.cwd(), 'src/app/painel/galeria/Galeria.tsx')
const caminhoDashboard = resolve(process.cwd(), 'src/app/painel/DashboardOperacional.tsx')
const caminhoFontes = resolve(process.cwd(), 'src')

const componentesPublicos = [
  'AjudaContextual',
  'BotaoLink',
  'ConfirmacaoIrreversivel',
  'DetalheEmCamadas',
  'DetalhesTecnicos',
  'EstadoAviso',
  'EstadoCarregando',
  'EstadoErro',
  'EstadoIndisponivel',
  'EstadoSucesso',
  'EstadoVazio',
  'FiltrosNaUrl',
  'GrupoDeAcoes',
  'IndicadorOperacional',
  'JornadaGuiada',
  'LinkTexto',
  'PaginaDoPainel',
  'RegiaoDePrioridades',
  'TabelaDeRegistros',
] as const

function linhasDoInventario(): string[][] {
  return readFileSync(caminhoInventario, 'utf8')
    .split('\n')
    .filter((linha) => /^\|\s*\/painel(?:\/|\s*\|)/.test(linha))
    .map((linha) => linha.split('|').slice(1, -1).map((celula) => celula.trim()))
}

function arquivos(caminho: string): string[] {
  return readdirSync(caminho, { withFileTypes: true }).flatMap((entrada) => {
    const destino = resolve(caminho, entrada.name)
    return entrada.isDirectory() ? arquivos(destino) : [destino]
  })
}

describe('certificacao global do Oikora UI Standard', () => {
  it('nao deixa rota atual pendente nem desvio sem decisao registrada', () => {
    const linhas = linhasDoInventario()

    expect(linhas).toHaveLength(18)
    for (const [rota, , , , , , situacao, desvio, destino] of linhas) {
      expect(situacao, rota).toBe('Conforme')
      expect(desvio, rota).toBe('—')
      expect(destino, rota).toBe('—')
    }
  })

  it('registra a composicao canonica de cada familia de tela', () => {
    for (const [rota, superficie, , composicao] of linhasDoInventario()) {
      if (superficie === 'Painel autenticado') {
        expect(composicao, rota).toContain('Shell')
        expect(composicao, rota).toContain('PaginaDoPainel')
      }

      if (superficie === 'Identidade sem shell') {
        expect(composicao, rota).toMatch(/PaginaDeIdentidade|LayoutLogin/)
      }
    }
  })

  it('mantem o vocabulario canonico nos filtros estruturados', () => {
    const fontes = arquivos(caminhoFontes)
      .filter((arquivo) => ['.ts', '.tsx'].includes(extname(arquivo)))
      .map((arquivo) => readFileSync(arquivo, 'utf8'))
      .filter((conteudo) => conteudo.includes('<FiltrosNaUrl'))

    expect(fontes.length).toBeGreaterThan(0)
    for (const fonte of fontes) {
      expect(fonte).not.toMatch(/rotuloAplicar=["'](?:Filtrar|Buscar)["']/)
      expect(fonte).not.toMatch(/rotuloLimpar=["']Limpar["']/)
    }

    const padrao = readFileSync(caminhoPadrao, 'utf8')
    expect(padrao).toContain('`Aplicar filtros` e `Limpar filtros`')
  })

  it('mantem documentacao, Public API e exemplos verificaveis correspondentes', () => {
    const padrao = readFileSync(caminhoPadrao, 'utf8')
    const publicApi = readFileSync(caminhoPublicApi, 'utf8')
    const exemplos = [
      readFileSync(caminhoGaleria, 'utf8'),
      readFileSync(caminhoDashboard, 'utf8'),
      ...arquivos(resolve(process.cwd(), 'src/shared/ui/__tests__')).map((arquivo) => readFileSync(arquivo, 'utf8')),
    ].join('\n')

    for (const componente of componentesPublicos) {
      expect(padrao, `${componente} sem contrato documentado`).toContain(`\`${componente}\``)
      expect(publicApi, `${componente} fora da Public API`).toMatch(new RegExp(`export \\{[^}]*\\b${componente}\\b`))
      expect(exemplos, `${componente} sem exemplo ou teste verificavel`).toMatch(
        new RegExp(`(?:<${componente}\\b|describe\\([^\\n]*${componente})`),
      )
    }
  })

  it('trata superficies futuras como gate e publica a evidencia final', () => {
    const inventario = readFileSync(caminhoInventario, 'utf8')
    const superficiesFuturas = inventario
      .split('\n')
      .filter((linha) => /^\| (?:Área web do membro|Formulários e páginas públicas|Aplicativo das lojas) \|/.test(linha))
      .map((linha) => linha.split('|').slice(1, -1).map((celula) => celula.trim()))

    expect(superficiesFuturas.map(([superficie]) => superficie)).toEqual([
      'Área web do membro',
      'Formulários e páginas públicas',
      'Aplicativo das lojas',
    ])
    for (const [superficie, situacao] of superficiesFuturas) {
      expect(situacao, superficie).toBe('Não implementada')
    }
    expect(inventario).toContain('Gate para novas superfícies')
    expect(existsSync(caminhoEvidencias)).toBe(true)

    const evidencias = readFileSync(caminhoEvidencias, 'utf8')
    expect(evidencias).toContain('18 de 18')
    expect(evidencias).toContain('Superfícies futuras não implementadas')
    expect(evidencias).toContain('Sem desvio aberto')
  })
})
