import Box from '@mui/material/Box'
import Typography from '@mui/material/Typography'
import { useId, type ReactNode } from 'react'
import { GrupoDeAcoes } from '../GrupoDeAcoes'

/** Larguras máximas do conteúdo: formulário curto ou tela de consulta. Em monitor largo o texto não se estica. */
const LARGURAS = { estreita: 760, media: 1040, larga: 1360 } as const

export interface PaginaDoPainelProps {
  /** Título da tela (h1), já traduzido. */
  titulo: string
  /** Uma frase sobre o que a tela faz, já traduzida. */
  descricao?: ReactNode
  /** Ações principais da tela (ex.: "Cadastrar pessoa"); quebram para baixo do título em tela estreita. */
  acoes?: ReactNode
  /** Nome acessível do grupo de ações. */
  rotuloAcoes?: string
  /** Link de volta, apresentado com indicação direcional e separado do título (ex.: "Voltar para Pessoas"). */
  voltar?: ReactNode
  largura?: keyof typeof LARGURAS
  children: ReactNode
}

/**
 * Moldura das telas do painel (OIK-ADR-0014): cabeçalho no padrão do login (título forte, apoio em
 * texto secundário), ações que quebram linha e largura máxima centrada, sem rolagem horizontal de 320 px
 * a monitores ultrawide (WCAG 1.4.10).
 */
export function PaginaDoPainel({ titulo, descricao, acoes, rotuloAcoes = 'Ações da página', voltar, largura = 'larga', children }: PaginaDoPainelProps): ReactNode {
  const idTitulo = useId()
  const idDescricao = useId()
  return (
    <Box
      component="section"
      aria-labelledby={idTitulo}
      aria-describedby={descricao ? idDescricao : undefined}
      sx={{ width: '100%', maxWidth: LARGURAS[largura], mx: 'auto', display: 'grid', gap: { xs: 2.5, md: 3 }, minWidth: 0 }}
    >
      <Box component="header" sx={{ display: 'flex', flexWrap: 'wrap', alignItems: 'flex-end', justifyContent: 'space-between', gap: 2 }}>
        <Box sx={{ display: 'grid', gap: 1, flex: '1 1 18rem', minWidth: 0 }}>
          {voltar && (
            <Box
              sx={{
                display: 'inline-flex',
                alignItems: 'center',
                gap: 0.75,
                justifySelf: 'start',
                mb: 1,
                color: 'primary.main',
                '& > a': {
                  minHeight: 36,
                  display: 'inline-flex',
                  alignItems: 'center',
                  px: 0.5,
                  borderRadius: 1,
                  fontWeight: 700,
                  textDecoration: 'none',
                  textUnderlineOffset: '0.2em',
                },
                '& > a:hover': {
                  bgcolor: 'action.hover',
                  textDecoration: 'underline',
                },
                '& > a:focus-visible': {
                  outline: '2px solid',
                  outlineColor: 'primary.main',
                  outlineOffset: 2,
                },
              }}
            >
              <Typography component="span" aria-hidden="true" sx={{ fontSize: '1.25rem', lineHeight: 1, fontWeight: 700 }}>
                ←
              </Typography>
              {voltar}
            </Box>
          )}
          <Typography id={idTitulo} variant="h1" sx={{ fontSize: { xs: '1.625rem', md: '2rem' }, textWrap: 'balance' }}>
            {titulo}
          </Typography>
          {descricao && (
            <Typography id={idDescricao} color="text.secondary" sx={{ maxWidth: '65ch' }}>
              {descricao}
            </Typography>
          )}
        </Box>
        {acoes && (
          <Box sx={{ flex: { xs: '1 1 100%', sm: '0 1 auto' }, minWidth: 0 }}>
            <GrupoDeAcoes rotulo={rotuloAcoes}>{acoes}</GrupoDeAcoes>
          </Box>
        )}
      </Box>
      {children}
    </Box>
  )
}
