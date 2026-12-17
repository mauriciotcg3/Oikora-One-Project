// Public API da feature Identidade (FE-MOD-003).
export { identidadePtBR } from './i18n/pt-BR'
export { useSair } from './model/useAutenticacao'
export { semAcessoDeMembro, type Me } from './api/conta'
export { chaveMe, useEscolherOrganizacao, useMe, useSessaoMembro } from './model/useConta'
export { AvisoContato } from './ui/Conta/AvisoContato'
export { CadastroDoisFatores } from './ui/CadastroDoisFatores'
export { DialogoElevacao } from './ui/DialogoElevacao'
export { PaginaConvite } from './ui/PaginaConvite'
export { PaginaLogin } from './ui/PaginaLogin'
export { SeletorOrganizacao } from './ui/SeletorOrganizacao'

// Páginas que a entrada `membro` carrega sob demanda: os formulários ficam fora do bundle inicial (FE-PERF-002).
export const carregarPaginaLogin = () => import('./ui/PaginaLogin')
export const carregarPaginaCriarConta = () => import('./ui/Conta/PaginaCriarConta')
export const carregarPaginaPedidoVinculo = () => import('./ui/PedidoVinculo/PaginaPedidoVinculo')

/** Handlers da API simulada (MSW); carregados só no `pnpm dev`. */
export const carregarApiSimuladaIdentidade = async (): Promise<typeof import('./mocks/handlers').handlersIdentidade> =>
  (await import('./mocks/handlers')).handlersIdentidade
