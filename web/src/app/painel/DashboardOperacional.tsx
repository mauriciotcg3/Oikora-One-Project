import Box from '@mui/material/Box'
import Chip from '@mui/material/Chip'
import Paper from '@mui/material/Paper'
import Typography from '@mui/material/Typography'
import type { TFunction } from 'i18next'
import type { ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { useResumoOperacionalAutorizacao } from '../../features/Autorizacao'
import { useResumoOperacionalAvisos } from '../../features/Avisos'
import { SeletorOrganizacao } from '../../features/Identidade'
import { useResumoOperacionalPessoas } from '../../features/Pessoas'
import { ErroHttp } from '../../shared/http'
import { BotaoLink, EstadoCarregando, EstadoErro, EstadoIndisponivel, PaginaDoPainel } from '../../shared/ui'
import { useCapacidades } from './capacidades'

interface IndicadorDoDashboard {
  chave: string
  rotulo: string
  valor: number
  criterio: string
  referencia_temporal: string
  prioridade: 'informacao' | 'acao'
  destino: string
}

interface AvisoDeDisponibilidade {
  codigo: string
  mensagem: string
}

interface ConsultaDoModulo {
  data?: {
    indicadores: readonly IndicadorDoDashboard[]
    avisos_de_disponibilidade: readonly AvisoDeDisponibilidade[]
  }
  error: Error | null
  isError: boolean
  isPending: boolean
  refetch: () => unknown
}

interface EstadoDoModuloProps {
  consulta: ConsultaDoModulo
  nome: string
}

interface ApresentacaoDoIndicador {
  rotulo: string
  descricao: string
  acao: string
}

const ORDEM_DAS_ACOES = [
  'solicitacoes_pendentes',
  'transferencias_pendentes',
  'avisos_acionaveis',
  'possiveis_duplicidades',
  'fichas_incompletas',
] as const

function EstadoDoModulo({ consulta, nome }: EstadoDoModuloProps): ReactNode {
  const { t } = useTranslation('painel')

  if (consulta.isPending) return <EstadoCarregando texto={t('inicio.carregando', { nome })} />

  if (consulta.isError) {
    const erro = consulta.error instanceof ErroHttp ? consulta.error : null
    const itens = [
      erro?.corpo.request_id ? { rotulo: t('inicio.detalhes.pedido'), valor: erro.corpo.request_id } : null,
      erro?.traceId ? { rotulo: t('inicio.detalhes.rastro'), valor: erro.traceId } : null,
    ].filter((item): item is { rotulo: string; valor: string } => item !== null)

    return (
      <EstadoErro
        titulo={t('inicio.indisponivel', { nome })}
        texto={t('inicio.erroTexto')}
        rotuloTentar={t('inicio.tentarDeNovo')}
        aoTentarDeNovo={() => { void consulta.refetch() }}
        detalhes={itens.length > 0 ? {
          rotulo: t('inicio.detalhes.abrir'),
          rotuloCopiar: t('inicio.detalhes.copiar'),
          itens,
        } : undefined}
      />
    )
  }

  const aviso = consulta.data?.avisos_de_disponibilidade[0]
  if (aviso?.codigo.endsWith('_nao_autorizado')) return null

  if (aviso) {
    return (
      <EstadoIndisponivel
        titulo={t('inicio.parcialmenteIndisponivel', { nome })}
        texto={aviso.mensagem}
        rotuloTentar={t('inicio.tentarDeNovo')}
        aoTentarDeNovo={() => { void consulta.refetch() }}
      />
    )
  }

  return null
}

/** Traduz o contrato técnico de cada módulo em impacto e próximo passo para quem opera o painel. */
function apresentacao(indicador: IndicadorDoDashboard, t: TFunction<'painel'>): ApresentacaoDoIndicador {
  switch (indicador.chave) {
    case 'solicitacoes_pendentes':
      return {
        rotulo: t('inicio.indicadores.solicitacoesPendentes.rotulo'),
        descricao: t('inicio.indicadores.solicitacoesPendentes.descricao'),
        acao: t('inicio.indicadores.solicitacoesPendentes.acao'),
      }
    case 'transferencias_pendentes':
      return {
        rotulo: t('inicio.indicadores.transferenciasPendentes.rotulo'),
        descricao: t('inicio.indicadores.transferenciasPendentes.descricao'),
        acao: t('inicio.indicadores.transferenciasPendentes.acao'),
      }
    case 'avisos_acionaveis':
      return {
        rotulo: indicador.rotulo,
        descricao: t('inicio.indicadores.avisosAcionaveis.descricao'),
        acao: t('inicio.indicadores.avisosAcionaveis.acao'),
      }
    case 'possiveis_duplicidades':
      return {
        rotulo: t('inicio.indicadores.duplicidades.rotulo'),
        descricao: t('inicio.indicadores.duplicidades.descricao'),
        acao: t('inicio.indicadores.duplicidades.acao'),
      }
    case 'fichas_incompletas':
      return {
        rotulo: t('inicio.indicadores.fichasIncompletas.rotulo'),
        descricao: t('inicio.indicadores.fichasIncompletas.descricao'),
        acao: t('inicio.indicadores.fichasIncompletas.acao'),
      }
    case 'pessoas_ativas':
      return {
        rotulo: t('inicio.indicadores.pessoasAtivas.rotulo'),
        descricao: t('inicio.indicadores.pessoasAtivas.descricao'),
        acao: t('inicio.indicadores.pessoasAtivas.acao'),
      }
    case 'avisos_nao_lidos':
      return {
        rotulo: t('inicio.indicadores.avisosNaoLidos.rotulo'),
        descricao: t('inicio.indicadores.avisosNaoLidos.descricao'),
        acao: t('inicio.indicadores.avisosNaoLidos.acao'),
      }
    default:
      return { rotulo: indicador.rotulo, descricao: indicador.criterio, acao: t('inicio.verDetalhes') }
  }
}

function CartaoDeAcao({ indicador }: { indicador: IndicadorDoDashboard }): ReactNode {
  const { t } = useTranslation('painel')
  const texto = apresentacao(indicador, t)

  return (
    <Paper
      component="li"
      aria-label={indicador.rotulo}
      variant="outlined"
      sx={{
        display: 'grid',
        gridTemplateColumns: { xs: '1fr', sm: 'auto minmax(0, 1fr) auto' },
        alignItems: { sm: 'center' },
        gap: { xs: 1.5, sm: 2.5 },
        p: { xs: 2, sm: 2.5 },
        borderColor: 'warning.main',
        minWidth: 0,
      }}
    >
      <Box sx={{ display: 'flex', alignItems: 'baseline', gap: 0.75, minWidth: '4.5rem' }}>
        <Typography component="strong" variant="h4">{indicador.valor}</Typography>
        <Typography component="span" variant="caption" color="text.secondary">{t('inicio.itens', { count: indicador.valor })}</Typography>
      </Box>
      <Box sx={{ minWidth: 0 }}>
        <Typography component="h3" variant="h6">{texto.rotulo}</Typography>
        <Typography color="text.secondary">{texto.descricao}</Typography>
      </Box>
      <BotaoLink size="small" variant="contained" to={indicador.destino as never}>{texto.acao}</BotaoLink>
    </Paper>
  )
}

function CartaoDeSinal({ indicador }: { indicador: IndicadorDoDashboard }): ReactNode {
  const { t } = useTranslation('painel')
  const texto = apresentacao(indicador, t)

  return (
    <Paper role="group" aria-label={texto.rotulo} variant="outlined" sx={{ display: 'grid', gap: 1, p: 2.5, minWidth: 0 }}>
      <Typography component="p" variant="h4">{indicador.valor}</Typography>
      <Typography component="h3" variant="subtitle1" fontWeight={700}>{texto.rotulo}</Typography>
      <Typography color="text.secondary" variant="body2">{texto.descricao}</Typography>
      <BotaoLink size="small" variant="text" to={indicador.destino as never} sx={{ justifySelf: 'start' }}>{texto.acao}</BotaoLink>
    </Paper>
  )
}

/** Entrada decisória: resume o estado, prioriza próximos passos e só então mostra sinais de acompanhamento. */
export function DashboardOperacional(): ReactNode {
  const { t } = useTranslation('painel')
  const { organizacao, tem } = useCapacidades()
  const organizacaoId = organizacao?.id ?? null
  const podeVerPessoas = tem('pessoas.ver')
  const podeAprovarSolicitacoes = tem('permissoes.solicitacoes.aprovar')
  const pessoas = useResumoOperacionalPessoas(organizacaoId, podeVerPessoas)
  const avisos = useResumoOperacionalAvisos(organizacaoId)
  const autorizacao = useResumoOperacionalAutorizacao(organizacaoId, podeAprovarSolicitacoes)

  const consultasVisiveis: Array<{ nome: string; consulta: ConsultaDoModulo }> = [
    ...(podeVerPessoas ? [{ nome: t('inicio.modulos.pessoas'), consulta: pessoas }] : []),
    { nome: t('inicio.modulos.avisos'), consulta: avisos },
    ...(podeAprovarSolicitacoes ? [{ nome: t('inicio.modulos.solicitacoes'), consulta: autorizacao }] : []),
  ]
  const indicadores = consultasVisiveis.flatMap(({ consulta }) => consulta.data?.indicadores ?? [])
  const prioridades = indicadores
    .filter((indicador) => indicador.prioridade === 'acao' && indicador.valor > 0)
    .sort((a, b) => {
      const posicaoA = ORDEM_DAS_ACOES.indexOf(a.chave as typeof ORDEM_DAS_ACOES[number])
      const posicaoB = ORDEM_DAS_ACOES.indexOf(b.chave as typeof ORDEM_DAS_ACOES[number])
      return (posicaoA < 0 ? ORDEM_DAS_ACOES.length : posicaoA) - (posicaoB < 0 ? ORDEM_DAS_ACOES.length : posicaoB)
    })
  const sinais = indicadores.filter((indicador) => indicador.prioridade === 'informacao')
  const carregando = consultasVisiveis.some(({ consulta }) => consulta.isPending)
  const resumo = carregando
    ? t('inicio.resumo.carregando')
    : prioridades.length === 0
      ? t('inicio.resumo.emDia')
      : t('inicio.resumo.pendencias', { count: prioridades.length })

  return (
    <PaginaDoPainel titulo={t('inicio.titulo')} descricao={t('inicio.texto')} acoes={<SeletorOrganizacao />}>
      <Box sx={{ display: 'grid', gap: { xs: 3, md: 4 } }}>
        <Paper
          role="status"
          aria-live="polite"
          elevation={0}
          sx={{ display: 'grid', gap: 1, p: { xs: 2.5, md: 3.5 }, bgcolor: 'primary.main', color: 'primary.contrastText' }}
        >
          <Chip label={t('inicio.resumo.rotulo')} size="small" sx={{ justifySelf: 'start', bgcolor: 'rgba(255,255,255,0.16)', color: 'inherit' }} />
          <Typography component="p" variant="h4">{resumo}</Typography>
          <Typography sx={{ maxWidth: '65ch', opacity: 0.86 }}>
            {prioridades.length > 0 ? t('inicio.resumo.orientacao') : t('inicio.resumo.orientacaoEmDia')}
          </Typography>
        </Paper>

        {prioridades.length > 0 && (
          <Box component="section" aria-labelledby="titulo-acoes-recomendadas" sx={{ display: 'grid', gap: 2 }}>
            <Box>
              <Typography id="titulo-acoes-recomendadas" component="h2" variant="h5">{t('inicio.acoesRecomendadas')}</Typography>
              <Typography color="text.secondary">{t('inicio.acoesRecomendadasTexto')}</Typography>
            </Box>
            <Box component="ol" sx={{ display: 'grid', gap: 1.5, m: 0, p: 0, listStyle: 'none' }}>
              {prioridades.map((indicador) => <CartaoDeAcao key={indicador.chave} indicador={indicador} />)}
            </Box>
          </Box>
        )}

        {sinais.length > 0 && (
          <Box component="section" aria-labelledby="titulo-sinais" sx={{ display: 'grid', gap: 2 }}>
            <Box>
              <Typography id="titulo-sinais" component="h2" variant="h5">{t('inicio.sinais')}</Typography>
              <Typography color="text.secondary">{t('inicio.sinaisTexto')}</Typography>
            </Box>
            <Box sx={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(min(100%, 15rem), 1fr))', gap: 2 }}>
              {sinais.map((indicador) => <CartaoDeSinal key={indicador.chave} indicador={indicador} />)}
            </Box>
          </Box>
        )}

        <Box aria-label={t('inicio.estadoDosModulos')} sx={{ display: 'grid', gap: 2 }}>
          {consultasVisiveis.map(({ nome, consulta }) => (
            <EstadoDoModulo key={nome} nome={nome} consulta={consulta} />
          ))}
        </Box>
      </Box>
    </PaginaDoPainel>
  )
}
