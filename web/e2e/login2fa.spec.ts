import { expect, test } from '@playwright/test'
import { verificarAcessibilidade } from './apoio/acessibilidade'
import { administrador } from './apoio/contas'
import { entrar } from './apoio/sessao'

// T-45, caso 1 (CA-10): o Administrador só entra no painel com senha + código de 2FA.

test('o administrador entra com senha e código de 2FA e chega ao painel', async ({ page }) => {
  await entrar(page, administrador, { verificarTelas: true })

  await expect(page).toHaveURL(/\/painel\/?$/)
  await verificarAcessibilidade(page, 'início do painel')
})

test('sem o código de 2FA o administrador não chega ao painel', async ({ page }) => {
  await page.goto('/painel/login')
  await page.getByLabel('E-mail ou celular').fill(administrador.identificador)
  await page.getByLabel('Senha', { exact: true }).fill(administrador.senha)
  await page.getByRole('button', { name: 'Entrar' }).click()
  await expect(page.getByRole('heading', { name: 'Confirme que é você' })).toBeVisible()

  // Pular a etapa do código e abrir o painel direto: a API ainda não tem sessão para ele.
  await page.goto('/painel/')
  await expect(page).toHaveURL(/\/painel\/login/)
})
