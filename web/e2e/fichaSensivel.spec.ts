import { expect, test, type Page } from '@playwright/test'
import { verificarAcessibilidade } from './apoio/acessibilidade'
import { administrador, organizacoes, pessoaComSaude, secretaria, type ContaE2e } from './apoio/contas'
import { entrar, escolherOrganizacao } from './apoio/sessao'

// T-45, caso 3 (CA-03; OIK-ADR-0004 §3): sem `saude.ver` a seção saúde nem chega à ficha; quem tem vê.

async function abrirFicha(page: Page, conta: ContaE2e, organizacao?: string): Promise<void> {
  await entrar(page, conta)
  if (organizacao) await escolherOrganizacao(page, organizacao)
  await page.goto('/painel/pessoas')
  await page.getByRole('button', { name: `Abrir ficha de ${pessoaComSaude.nome}` }).click()
  await expect(page.getByRole('heading', { name: pessoaComSaude.nome })).toBeVisible()
}

const secoes = (page: Page) => page.getByRole('tablist', { name: 'Seções da ficha' })

test('a secretaria sem saude.ver abre a ficha e não vê a seção saúde', async ({ page }) => {
  await abrirFicha(page, secretaria)

  await expect(secoes(page).getByRole('tab', { name: 'Dados pessoais' })).toBeVisible()
  await expect(secoes(page).getByRole('tab', { name: 'Saúde' })).toHaveCount(0)
  await expect(page.getByText(pessoaComSaude.tipoSanguineo, { exact: true })).toHaveCount(0)
  await verificarAcessibilidade(page, 'ficha (secretaria)')
})

test('o administrador abre a mesma ficha e vê a seção saúde', async ({ page }) => {
  // O administrador tem dois acessos: escolhe a organização da ficha.
  await abrirFicha(page, administrador, organizacoes.demonstracao)

  await secoes(page).getByRole('tab', { name: 'Saúde' }).click()
  await expect(page.getByRole('tabpanel').getByText(pessoaComSaude.tipoSanguineo, { exact: true })).toBeVisible()
  await verificarAcessibilidade(page, 'ficha, seção saúde (administrador)')
})
