import { expect, type Page } from '@playwright/test'
import { verificarAcessibilidade } from './acessibilidade'
import { esperarCodigo, marcarLogDeCodigos } from './codigos'
import type { ContaE2e } from './contas'

interface OpcoesEntrar {
  /** Roda o axe nas telas de login e de código no caminho (jornada de login). */
  verificarTelas?: boolean
}

/** Entra pela tela de login do painel, com o código de 2FA do adapter falso quando a conta tem 2FA. */
export async function entrar(page: Page, conta: ContaE2e, opcoes: OpcoesEntrar = {}): Promise<void> {
  await page.goto('/painel/login')
  await expect(page.getByRole('heading', { name: 'Entrar' })).toBeVisible()
  if (opcoes.verificarTelas) await verificarAcessibilidade(page, 'login')

  await page.getByLabel('E-mail ou celular').fill(conta.identificador)
  await page.getByLabel('Senha', { exact: true }).fill(conta.senha)
  const marca = marcarLogDeCodigos()
  await page.getByRole('button', { name: 'Entrar' }).click()

  if (conta.doisFatores) {
    // O login confere a senha com bcrypt: no Docker sobre pasta do Windows passa de 5 s.
    await expect(page.getByRole('heading', { name: 'Confirme que é você' })).toBeVisible({ timeout: 20_000 })
    if (opcoes.verificarTelas) await verificarAcessibilidade(page, 'código de 2FA')
    await digitarCodigo(page, await esperarCodigo(marca, conta.identificador))
  }

  await esperarPainel(page)
}

/** Preenche as 6 caixas do código; o formulário confirma sozinho ao completar. */
export async function digitarCodigo(page: Page, codigo: string): Promise<void> {
  for (const [indice, digito] of [...codigo].entries()) {
    await page.getByLabel(`Dígito ${indice + 1}`, { exact: true }).fill(digito)
  }
}

/** Seletor de organização da página inicial (só aparece para quem tem acesso a mais de uma). */
export const seletorDeOrganizacao = (page: Page) => page.getByRole('combobox', { name: 'Organização' })

/**
 * Escolhe a organização ativa pelo seletor da página inicial. Quem tem mais de um acesso entra sem
 * organização escolhida (OIK-ADR-0002 §8): sem ela, as áreas de Pessoas não aparecem.
 */
export async function escolherOrganizacao(page: Page, nome: string): Promise<void> {
  await page.goto('/painel/')
  await seletorDeOrganizacao(page).click()
  await page.getByRole('option', { name: nome }).click()
  await expect(seletorDeOrganizacao(page)).toHaveText(nome)
  await expect(page.getByRole('navigation', { name: 'Menu do painel' }).getByRole('link', { name: 'Pessoas', exact: true })).toBeVisible()
}

/** O painel abriu: saiu do login e o menu lateral está na tela. */
export async function esperarPainel(page: Page): Promise<void> {
  await expect(page).not.toHaveURL(/\/painel\/login/, { timeout: 20_000 })
  await expect(page.getByRole('navigation').first()).toBeVisible()
}
