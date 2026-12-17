import { readFileSync } from 'node:fs'
import { resolve } from 'node:path'
import { describe, expect, it } from 'vitest'

const raiz = resolve(process.cwd(), '..')
const caminhoInventario = resolve(raiz, 'docs/ui/inventario-de-telas.md')
const caminhoRoteador = resolve(process.cwd(), 'src/app/painel/roteador.tsx')

const colunasObrigatorias = [
  'Rota',
  'Superfície',
  'Jornada',
  'Composição',
  'Estados',
  'Responsividade',
  'Situação',
  'Desvio',
  'Destino',
] as const

function rotasVisiveis(): string[] {
  const roteador = readFileSync(caminhoRoteador, 'utf8')
  return [...roteador.matchAll(/\bpath:\s*'([^']+)'/g)]
    .map(([, caminho]) => caminho === '/' ? '/painel' : `/painel/${caminho}`)
    .sort()
}

function linhasDoInventario(): string[][] {
  return readFileSync(caminhoInventario, 'utf8')
    .split('\n')
    .filter((linha) => /^\|\s*\/painel(?:\/|\s*\|)/.test(linha))
    .map((linha) => linha.split('|').slice(1, -1).map((celula) => celula.trim()))
}

describe('inventário de conformidade das telas', () => {
  it('mantém toda rota visível do painel no inventário', () => {
    const rotasInventariadas = linhasDoInventario().map(([rota]) => rota).sort()

    expect(rotasInventariadas).toEqual(rotasVisiveis())
  })

  it('mantém toda rota da área do membro no inventário', () => {
    const fonte = readFileSync(resolve(process.cwd(), 'src/app/membro/caminhos.ts'), 'utf8')
    const fixas = [...fonte.matchAll(/'(\/[^']*)'/g)].map(([, caminho]) => (caminho === '/' ? '/membro' : `/membro${caminho}`))
    const inventariadas = [...readFileSync(caminhoInventario, 'utf8').matchAll(/^\|\s*(\/membro[^\s|]*)/gm)].map(([, rota]) => rota)

    expect(inventariadas.sort()).toEqual([...fixas, '/membro/$'].sort())
    expect(readFileSync(caminhoInventario, 'utf8')).not.toMatch(/^\| Área web do membro \| Não implementada/m)
  })

  it('declara os critérios verificáveis de cada tela atual', () => {
    const inventario = readFileSync(caminhoInventario, 'utf8')
    const cabecalho = inventario.split('\n').find((linha) => linha.startsWith('| Rota |'))
    expect(cabecalho).toBeDefined()

    const colunas = cabecalho?.split('|').slice(1, -1).map((celula) => celula.trim())
    expect(colunas).toEqual(colunasObrigatorias)

    for (const linha of linhasDoInventario()) {
      expect(linha).toHaveLength(colunasObrigatorias.length)
      for (const celula of linha) expect(celula).not.toBe('')
    }
  })

  it('liga todo desvio a uma correção planejada', () => {
    for (const [rota, , , , , , situacao, desvio, destino] of linhasDoInventario()) {
      if (situacao === 'Conforme') {
        expect(desvio, rota).toBe('—')
        expect(destino, rota).toBe('—')
        continue
      }

      expect(desvio, `${rota} sem desvio objetivo`).not.toBe('—')
      expect(destino, `${rota} sem tarefa de correção`).toMatch(/T-\d{2}/)
    }
  })

  it('não apresenta superfícies futuras como já implementadas', () => {
    const inventario = readFileSync(caminhoInventario, 'utf8')

    expect(inventario).toContain('## Superfícies ainda não implementadas')
    expect(inventario).toMatch(/Formulários e páginas públicas[\s\S]*Não implementada/)
    expect(inventario).toMatch(/Aplicativo das lojas[\s\S]*Não implementada/)
  })
})
