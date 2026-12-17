import Box from '@mui/material/Box'
import Button from '@mui/material/Button'
import Typography from '@mui/material/Typography'
import { Outlet } from '@tanstack/react-router'
import { lazy, Suspense, useEffect, useRef, type MouseEvent, type ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import type { RotaDeEscalas } from '../../features/Escalas'
import { AvisoContato, carregarPaginaPedidoVinculo, semAcessoDeMembro, useEscolherOrganizacao, useMe, useSair, useSessaoMembro, type Me } from '../../features/Identidade'
import { EstadoCarregando, EstadoErro, useDefinirCorPrimaria } from '../../shared/ui'
import { Navegacao } from './Navegacao'

const ID_CONTEUDO = 'conteudo'
const PaginaPedidoVinculo = lazy(async () => ({ default: (await carregarPaginaPedidoVinculo()).PaginaPedidoVinculo }))

/**
 * Casca da área do membro: confere a sessão, aplica a cor da organização e decide o que abrir. Sem vínculo,
 * qualquer endereço mostra o pedido à igreja; a API recusa do mesmo jeito (`sem_acesso_membro`).
 */
export function AreaDoMembro({ rotas }: { rotas: readonly RotaDeEscalas[] }): ReactNode {
  const { t } = useTranslation('membro')
  const me = useMe()
  const ativa = me.data?.organizacao_ativa ?? null
  const sessao = useSessaoMembro(ativa?.id ?? null)
  const semVinculo = me.data?.organizacoes.length === 0 || semAcessoDeMembro(sessao.error)
  const aberta = sessao.isSuccess && !semVinculo
  useCorDaOrganizacao(aberta ? sessao.data.organizacao.cor_primaria : null)

  // `data === null`: sem sessão; `SessaoMembro` já está levando ao login.
  if (me.isPending || me.data === null) return <Moldura><EstadoCarregando texto={t('shell.carregando')} /></Moldura>
  if (me.isError || (sessao.isError && !semVinculo)) {
    return (
      <Moldura>
        <EstadoErro
          titulo={t('shell.erroTitulo')}
          texto={t('shell.erroTexto')}
          rotuloTentar={t('shell.tentarDeNovo')}
          aoTentarDeNovo={() => void (me.isError ? me : sessao).refetch()}
        />
      </Moldura>
    )
  }
  if (semVinculo) {
    return (
      <Moldura comSaida>
        <Suspense fallback={<EstadoCarregando texto={t('shell.carregando')} />}>
          <PaginaPedidoVinculo aoVincular={() => void me.refetch()} />
          <AvisoContato />
        </Suspense>
      </Moldura>
    )
  }
  if (ativa === null) return <Moldura comSaida><EscolhaDaOrganizacao organizacoes={me.data.organizacoes} /></Moldura>
  if (!aberta) return <Moldura><EstadoCarregando texto={t('shell.carregando')} /></Moldura>

  return (
    <Moldura comSaida nome={ativa.nome} navegacao={<Navegacao rotas={rotas} lidera={lideraOuMonta(me.data)} />}>
      <Outlet />
    </Moldura>
  )
}

function lideraOuMonta({ lideranca }: Me): boolean {
  return lideranca.ministerios_liderados.length + lideranca.ministerios_que_monta.length > 0
}

/** Cor primária da organização no tema; sem cor, ou fora da área, fica a cor Oikora (OIK-ADR-0006 §7). */
function useCorDaOrganizacao(cor: string | null): void {
  const definirCor = useDefinirCorPrimaria()
  useEffect(() => definirCor(cor), [cor, definirCor])
  useEffect(() => () => definirCor(null), [definirCor])
}

function EscolhaDaOrganizacao({ organizacoes }: { organizacoes: Me['organizacoes'] }): ReactNode {
  const { t } = useTranslation('membro')
  const escolher = useEscolherOrganizacao()
  return (
    <>
      <Typography variant="h1">{t('escolha.titulo')}</Typography>
      <Typography color="text.secondary">{t('escolha.texto')}</Typography>
      {escolher.isError && <Typography role="alert" color="error">{t('escolha.falhou')}</Typography>}
      {organizacoes.map((organizacao) => (
        <Button key={organizacao.id} variant="outlined" size="large" disabled={escolher.isPending} onClick={() => escolher.mutate(organizacao.id)}>
          {organizacao.nome}
        </Button>
      ))}
    </>
  )
}

/** Sair recarrega a entrada inteira: nada de quem saiu fica na memória para quem entra depois. */
function BotaoSair(): ReactNode {
  const { t } = useTranslation('membro')
  const sair = useSair()
  return (
    <>
      {sair.isError && <Typography role="alert" variant="body2" color="error">{t('shell.sairFalhou')}</Typography>}
      <Button color="inherit" size="small" disabled={sair.isPending} onClick={() => sair.mutate(undefined, { onSuccess: () => window.location.assign('/membro/login') })}>
        {t('shell.sair')}
      </Button>
    </>
  )
}

interface PropsMoldura {
  nome?: string
  comSaida?: boolean
  navegacao?: ReactNode
  children: ReactNode
}

/** Cabeçalho, conteúdo e, no celular, a navegação fixa embaixo, ao alcance do polegar (OIK-ADR-0019 §3). */
function Moldura({ nome, comSaida = false, navegacao, children }: PropsMoldura): ReactNode {
  const { t } = useTranslation('membro')
  const conteudo = useRef<HTMLElement>(null)
  const irAoConteudo = (evento: MouseEvent): void => {
    evento.preventDefault()
    conteudo.current?.focus()
  }
  return (
    <Box sx={{ minHeight: '100dvh', display: 'flex', flexDirection: 'column', bgcolor: 'background.default' }}>
      <Box
        component="a"
        href={`#${ID_CONTEUDO}`}
        onClick={irAoConteudo}
        sx={{ position: 'absolute', left: 8, top: -64, zIndex: 'tooltip', p: 1.5, borderRadius: 1, bgcolor: 'background.paper', color: 'text.primary', '&:focus': { top: 8 } }}
      >
        {t('shell.pularParaConteudo')}
      </Box>
      <Box component="header" sx={{ bgcolor: 'background.paper', borderBottom: 1, borderColor: 'divider' }}>
        <Box sx={{ maxWidth: 960, mx: 'auto', minHeight: 60, px: { xs: 2, sm: 3 }, display: 'flex', alignItems: 'center', gap: 2 }}>
          <Typography component="p" noWrap sx={{ flexGrow: 1, minWidth: 0, fontWeight: 600 }}>
            {nome ?? t('shell.titulo')}
          </Typography>
          {comSaida && <BotaoSair />}
        </Box>
      </Box>
      <Box
        component="main"
        id={ID_CONTEUDO}
        ref={conteudo}
        tabIndex={-1}
        sx={{ flexGrow: 1, width: '100%', maxWidth: 960, mx: 'auto', px: { xs: 2, sm: 3 }, py: { xs: 3, sm: 4 }, display: 'grid', alignContent: 'start', gap: 2, outline: 'none' }}
      >
        {children}
      </Box>
      {navegacao}
    </Box>
  )
}
