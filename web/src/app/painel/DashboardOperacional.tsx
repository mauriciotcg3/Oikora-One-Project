import Box from '@mui/material/Box'
import Typography from '@mui/material/Typography'
import type { ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { useResumoOperacionalAutorizacao } from '../../features/Autorizacao'
import { useResumoOperacionalAvisos } from '../../features/Avisos'
import { SeletorOrganizacao } from '../../features/Identidade'
import { useResumoOperacionalPessoas } from '../../features/Pessoas'
import { ErroHttp } from '../../shared/http'
import {
  BotaoLink,
  EstadoCarregando,
  EstadoErro,
  EstadoIndisponivel,
  IndicadorOperacional,
  PaginaDoPainel,
  RegiaoDePrioridades,
} from '../../shared/ui'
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

function acaoDoIndicador(indicador: IndicadorDoDashboard, prefixo: string): ReactNode {
  return (
    <BotaoLink size="small" variant="outlined" to={indicador.destino as never}>
      {prefixo} {indicador.rotulo.toLocaleLowerCase('pt-BR')}
    </BotaoLink>
  )
}

function cartaoDoIndicador(indicador: IndicadorDoDashboard, prefixo: string): ReactNode {
  return (
    <IndicadorOperacional
      rotulo={indicador.rotulo}
      valor={indicador.valor}
      criterio={indicador.criterio}
      referencia={indicador.referencia_temporal}
      acao={acaoDoIndicador(indicador, prefixo)}
    />
  )
}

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

/** Visão operacional por organização: prioridades acionáveis antes dos indicadores de acompanhamento. */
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
  const prioridades = indicadores.filter((indicador) => indicador.prioridade === 'acao')
  const acompanhamento = indicadores.filter((indicador) => indicador.prioridade === 'informacao')
  const prefixoAcao = t('inicio.ver')

  return (
    <PaginaDoPainel titulo={t('inicio.titulo')} descricao={t('inicio.texto')} acoes={<SeletorOrganizacao />}>
      <Box sx={{ display: 'grid', gap: 4 }}>
        <RegiaoDePrioridades
          titulo={t('inicio.prioridades')}
          prioridades={prioridades.map((indicador) => ({
            id: indicador.chave,
            titulo: indicador.rotulo,
            descricao: indicador.criterio,
            prioridade: 'alta',
            indicador: cartaoDoIndicador(indicador, prefixoAcao),
          }))}
        />

        <Box aria-label={t('inicio.estadoDosModulos')} sx={{ display: 'grid', gap: 2 }}>
          {consultasVisiveis.map(({ nome, consulta }) => (
            <EstadoDoModulo key={nome} nome={nome} consulta={consulta} />
          ))}
        </Box>

        <Box component="section" aria-labelledby="titulo-acompanhamento" sx={{ display: 'grid', gap: 2 }}>
          <Typography id="titulo-acompanhamento" component="h2" variant="h5">
            {t('inicio.acompanhamento')}
          </Typography>
          <Box sx={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(min(100%, 18rem), 1fr))', gap: 2 }}>
            {acompanhamento.map((indicador) => (
              <Box key={indicador.chave}>{cartaoDoIndicador(indicador, prefixoAcao)}</Box>
            ))}
          </Box>
        </Box>
      </Box>
    </PaginaDoPainel>
  )
}
