import AxeBuilder from '@axe-core/playwright'
import { expect, type Page } from '@playwright/test'

// OIK-ADR-0010 §5: violação séria ou crítica de acessibilidade falha a jornada (meta WCAG 2.2 AA).
const ETIQUETAS_WCAG = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']
const IMPACTOS_QUE_FALHAM = new Set(['serious', 'critical'])

export async function verificarAcessibilidade(page: Page, tela: string): Promise<void> {
  const resultado = await new AxeBuilder({ page }).withTags(ETIQUETAS_WCAG).analyze()

  const graves = resultado.violations
    .filter((violacao) => IMPACTOS_QUE_FALHAM.has(violacao.impact ?? ''))
    .map((violacao) => ({
      regra: violacao.id,
      impacto: violacao.impact,
      ajuda: violacao.help,
      alvos: violacao.nodes.map((no) => no.target.join(' ')),
    }))

  expect(graves, `violações sérias ou críticas do axe em "${tela}"`).toEqual([])
}
