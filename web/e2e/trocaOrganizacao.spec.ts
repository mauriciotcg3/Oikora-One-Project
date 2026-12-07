import { expect, test } from '@playwright/test'
import { verificarAcessibilidade } from './apoio/acessibilidade'
import { administrador, organizacoes } from './apoio/contas'
import { entrar, escolherOrganizacao, esperarPainel, seletorDeOrganizacao } from './apoio/sessao'

// T-45, caso 2 (OIK-ADR-0002 §8; OIK-ADR-0006 §10): a conta com dois acessos troca de organização
// numa aba; a outra aba, ainda na organização antiga, recebe 409 `organizacao_trocada` e recarrega.

test('trocar de organização numa aba faz a outra receber 409 e recarregar', async ({ context, page }) => {
  await entrar(page, administrador)
  await escolherOrganizacao(page, organizacoes.demonstracao)
  await verificarAcessibilidade(page, 'painel com seletor de organização')

  // Segunda aba na mesma sessão, ainda na organização de agora.
  const outraAba = await context.newPage()
  await outraAba.goto('/painel/')
  await esperarPainel(outraAba)
  await expect(seletorDeOrganizacao(outraAba)).toHaveText(organizacoes.demonstracao)

  await seletorDeOrganizacao(page).click()
  await page.getByRole('option', { name: organizacoes.segunda }).click()
  await expect(seletorDeOrganizacao(page)).toHaveText(organizacoes.segunda)

  // O próximo pedido da outra aba sai com X-Organizacao-Esperada antiga. Sem trazer a aba para a
  // frente: ganhar foco refaz o `/me` antes, e a aba adota a organização nova sem passar pelo 409.
  // Só status e rota: a aba recarrega logo em seguida e o corpo do 409 pode não estar mais legível.
  const conflito = outraAba.waitForResponse(
    (resposta) => resposta.status() === 409 && new URL(resposta.url()).pathname.startsWith('/api/v1/painel/'),
  )
  const recarga = outraAba.waitForEvent('load')
  await outraAba.getByRole('navigation', { name: 'Menu do painel' }).getByRole('link', { name: 'Pessoas', exact: true }).click()
  await conflito
  await recarga

  // Depois de recarregar, a aba continua em Pessoas, já com a organização nova no topo.
  await esperarPainel(outraAba)
  await expect(outraAba.getByRole('banner')).toContainText(organizacoes.segunda)
  await expect(outraAba.getByRole('heading', { name: 'Pessoas' })).toBeVisible()
})
