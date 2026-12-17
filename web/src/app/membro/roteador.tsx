import { useQueryClient } from '@tanstack/react-query'
import { createRootRoute, createRoute, createRouter, lazyRouteComponent, Outlet, useRouter, type RouterHistory } from '@tanstack/react-router'
import type { ReactNode } from 'react'
import { rotasDeEscalas, type RotaDeEscalas } from '../../features/Escalas'
import { carregarPaginaCriarConta, carregarPaginaLogin } from '../../features/Identidade'
import { AreaDoMembro } from './AreaDoMembro'
import { CAMINHOS } from './caminhos'
import { Inicio, PaginaNaoEncontrada } from './paginas'

// Rotas da entrada `membro` (OIK-ADR-0019), servidas sob /membro. As telas da feature Escalas entram sozinhas,
// pelos arquivos em `features/Escalas/rotas/`.

/**
 * Para onde ir depois do login. O valor vem da URL: só vale caminho desta entrada, nunca outro site nem o
 * próprio login.
 */
export function destinoSeguro(voltar: string | undefined): string {
  const interno = voltar !== undefined && /^\/(?![/\\])/.test(voltar)
  return interno && !/^\/login(?:[/?#]|$)/.test(voltar) ? voltar : CAMINHOS.inicio
}

const lerVoltar = (busca: Record<string, unknown>): { voltar?: string } =>
  typeof busca.voltar === 'string' ? { voltar: busca.voltar } : {}

/** Depois de entrar, criar conta ou sair: nada da conta anterior fica no cache. */
function useAbrir(): (caminho: string) => void {
  const roteador = useRouter()
  const clienteConsulta = useQueryClient()
  return (caminho) => {
    clienteConsulta.clear()
    void roteador.navigate({ to: caminho, replace: true })
  }
}

const PaginaLogin = lazyRouteComponent(carregarPaginaLogin, 'PaginaLogin')
const PaginaCriarConta = lazyRouteComponent(carregarPaginaCriarConta, 'PaginaCriarConta')

const raiz = createRootRoute({ component: Outlet })
const rotaLogin = createRoute({ getParentRoute: () => raiz, path: CAMINHOS.login, validateSearch: lerVoltar, component: TelaLogin })
const rotaCriarConta = createRoute({ getParentRoute: () => raiz, path: CAMINHOS.criarConta, validateSearch: lerVoltar, component: TelaCriarConta })

function TelaLogin(): ReactNode {
  const { voltar } = lerVoltar(rotaLogin.useSearch())
  const roteador = useRouter()
  const abrir = useAbrir()
  return (
    <PaginaLogin
      entrada="membro"
      aoEntrar={() => abrir(destinoSeguro(voltar))}
      aoCriarConta={() => void roteador.navigate({ to: CAMINHOS.criarConta as string, search: { voltar } as never })}
    />
  )
}

function TelaCriarConta(): ReactNode {
  const { voltar } = lerVoltar(rotaCriarConta.useSearch())
  const roteador = useRouter()
  const abrir = useAbrir()
  return (
    <PaginaCriarConta
      aoConcluir={() => abrir(destinoSeguro(voltar))}
      aoEntrar={() => void roteador.navigate({ to: CAMINHOS.login as string, search: { voltar } as never })}
    />
  )
}

export function criarRoteador(historia?: RouterHistory, rotas: readonly RotaDeEscalas[] = rotasDeEscalas) {
  // Tudo que precisa de sessão fica dentro da área do membro, inclusive o endereço desconhecido.
  const area = createRoute({ getParentRoute: () => raiz, id: 'area', component: () => <AreaDoMembro rotas={rotas} /> })
  const filhas = rotas.map((rota) =>
    createRoute({ getParentRoute: () => area, path: rota.caminho, component: lazyRouteComponent(rota.carregar) }),
  )
  const arvore = raiz.addChildren([
    rotaLogin,
    rotaCriarConta,
    area.addChildren([
      createRoute({ getParentRoute: () => area, path: CAMINHOS.inicio, component: Inicio }),
      createRoute({ getParentRoute: () => area, path: '$', component: PaginaNaoEncontrada }),
      ...filhas,
    ]),
  ])
  return createRouter({ routeTree: arvore, basepath: '/membro', history: historia })
}

/** 401: vai ao login e guarda a tela em que a pessoa estava. */
export function irAoLogin(roteador: ReturnType<typeof criarRoteador>): void {
  const { pathname, href } = roteador.state.location
  if (pathname === CAMINHOS.login || pathname === CAMINHOS.criarConta) return
  void roteador.navigate({ to: CAMINHOS.login as string, search: { voltar: destinoSeguro(href) } as never, replace: true })
}
