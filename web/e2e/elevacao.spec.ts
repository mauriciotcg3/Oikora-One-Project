import { expect, test, type Page } from '@playwright/test'
import { verificarAcessibilidade } from './apoio/acessibilidade'
import { esperarCodigo, marcarLogDeCodigos } from './apoio/codigos'
import { administrador, organizacoes } from './apoio/contas'
import { entrar, escolherOrganizacao } from './apoio/sessao'

// T-45, caso 4 (OIK-ADR-0003 §9; OIK-ADR-0006 §10): com a elevação expirada, o pedido volta 403
// `elevacao_necessaria`, o diálogo abre sobre a tela e o formulário preenchido continua lá.
//
// A elevação expira no servidor por tempo sem uso. A pilha das jornadas sobe com
// OIKORA_ELEVACAO_OCIOSA_MINUTOS=1; o relógio do navegador fica parado durante a espera para nenhum
// pedido periódico (contador de avisos, foco) renovar o uso, e depois é avançado o mesmo tanto.
const OCIOSIDADE_MS = Number(process.env.OIKORA_E2E_ELEVACAO_OCIOSA_MS ?? 60_000) + 5_000

const campoNome = (page: Page) => page.getByLabel('Nome completo')
const dialogo = (page: Page) => page.getByRole('dialog', { name: 'Confirme que é você' })

async function deixarElevacaoExpirar(page: Page): Promise<void> {
  await page.clock.pauseAt(Date.now() + 1_000)
  await page.waitForTimeout(OCIOSIDADE_MS)
  await page.clock.runFor(OCIOSIDADE_MS)
  // De volta ao tempo normal: o axe e o próprio painel dependem dos timers do navegador.
  await page.clock.resume()
}

test('elevação expirada abre o diálogo e preserva o formulário', async ({ page }) => {
  test.slow()
  const sufixo = String(Date.now()).slice(-8)
  const nome = `Pessoa Jornada Elevação ${sufixo}`
  // Celular novo a cada execução: o cadastro rápido alerta duplicidade por contato.
  const celular = `(11) 9${sufixo.slice(0, 4)}-${sufixo.slice(4)}`

  await page.clock.install()
  await entrar(page, administrador)
  await escolherOrganizacao(page, organizacoes.demonstracao)
  await page.goto('/painel/pessoas/nova')
  await campoNome(page).fill(nome)
  await page.getByRole('combobox', { name: 'Igreja' }).click()
  await page.getByRole('option', { name: 'Sede' }).click()
  await page.getByLabel('Celular').fill(celular)

  await deixarElevacaoExpirar(page)
  await page.getByRole('button', { name: 'Salvar e abrir ficha' }).click()

  // Cancelar: o diálogo fecha e nada do que foi digitado se perde.
  await expect(dialogo(page)).toBeVisible()
  await verificarAcessibilidade(page, 'diálogo de elevação')
  await dialogo(page).getByRole('button', { name: 'Cancelar' }).click()
  await expect(dialogo(page)).toBeHidden()
  await expect(campoNome(page)).toHaveValue(nome)

  // Confirmar com senha e código: o pedido é repetido e a ficha nova abre.
  await page.getByRole('button', { name: 'Salvar e abrir ficha' }).click()
  await expect(dialogo(page)).toBeVisible()
  await dialogo(page).getByLabel('Senha').fill(administrador.senha)
  const marca = marcarLogDeCodigos()
  await dialogo(page).getByRole('button', { name: 'Continuar' }).click()
  await expect(dialogo(page).getByLabel('Código')).toBeVisible()
  await dialogo(page).getByLabel('Código').fill(await esperarCodigo(marca, administrador.identificador))
  await dialogo(page).getByRole('button', { name: 'Continuar' }).click()

  await expect(dialogo(page)).toBeHidden()
  await expect(page.getByRole('heading', { name: nome })).toBeVisible()
})
