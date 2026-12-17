import { zodResolver } from '@hookform/resolvers/zod'
import Box from '@mui/material/Box'
import Button from '@mui/material/Button'
import Link from '@mui/material/Link'
import Typography from '@mui/material/Typography'
import { useState, type ReactNode } from 'react'
import { Controller, useForm } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { z } from 'zod'
import type { MotivoContaRecusada, TipoDeContato } from '../../api/conta'
import { normalizarIdentificador, validarIdentificador } from '../../lib/identificador'
import { useCriarConta } from '../../model/useConta'
import { CampoIdentificador } from '../CampoIdentificador'
import { LayoutLogin } from '../LayoutLogin'
import { AvisoErro, Cabecalho, Tela } from '../partes'
import { CampoNovaSenha } from './CampoNovaSenha'
import { ConfirmarContato } from './ConfirmarContato'

const SENHA_MINIMA = 8

// Validação só de experiência (FE-SEC-001): senha vazada e contato em uso, só a API sabe.
const esquema = z
  .object({
    contato: z.string().superRefine((valor, contexto) => {
      const chave = validarIdentificador(valor)
      if (chave) contexto.addIssue({ code: 'custom', message: `validacao.${chave}` })
    }),
    senha: z.string(),
    repetida: z.string(),
  })
  .superRefine(({ senha, repetida }, contexto) => {
    if (senha.length < SENHA_MINIMA) contexto.addIssue({ code: 'custom', path: ['senha'], message: 'conta.senhaCurta' })
    if (senha !== repetida) contexto.addIssue({ code: 'custom', path: ['repetida'], message: 'conta.senhasDiferentes' })
  })

type Dados = z.infer<typeof esquema>

interface Props {
  /** A conta existe e a sessão está aberta, com o contato confirmado ou não. */
  aoConcluir: () => void
  aoEntrar: () => void
}

/** Criar conta sem convite (OIK-ADR-0003 §4, §6): a conta nasce sem igreja; o pedido de vínculo vem depois. */
export function PaginaCriarConta({ aoConcluir, aoEntrar }: Props): ReactNode {
  const { t } = useTranslation('identidade')
  const criar = useCriarConta()
  const [criada, setCriada] = useState<{ tipo: TipoDeContato; destino: string } | null>(null)
  const [recusa, setRecusa] = useState<MotivoContaRecusada | null>(null)
  const { control, register, handleSubmit, setFocus, formState } = useForm<Dados>({
    resolver: zodResolver(esquema),
    defaultValues: { contato: '', senha: '', repetida: '' },
  })
  const erro = (campo: keyof Dados): string | undefined => {
    const chave = formState.errors[campo]?.message
    return chave ? t(chave, { minimo: SENHA_MINIMA }) : undefined
  }

  const enviar = handleSubmit(async ({ contato, senha }) => {
    setRecusa(null)
    const resultado = await criar.mutateAsync({ contato: normalizarIdentificador(contato), senha })
    if (resultado.tipo === 'ja_autenticado') return aoConcluir()
    if (resultado.tipo === 'criada') return setCriada({ tipo: resultado.contato, destino: contato.trim() })
    setRecusa(resultado.motivo)
    if (resultado.motivo === 'contato' || resultado.motivo === 'senha') setFocus(resultado.motivo)
  })

  if (criada) {
    return (
      <LayoutLogin>
        <ConfirmarContato {...criada} aoConfirmar={aoConcluir} aoAdiar={aoConcluir} />
      </LayoutLogin>
    )
  }

  return (
    <LayoutLogin>
      <Tela rotuloId="titulo-criar-conta">
        <Cabecalho id="titulo-criar-conta" titulo={t('conta.titulo')}>
          {t('conta.subtitulo')}
        </Cabecalho>
        {recusa ? <AvisoErro>{t(`conta.recusada.${recusa}`)}</AvisoErro> : null}
        <Box component="form" noValidate onSubmit={(evento) => void enviar(evento)} sx={{ display: 'grid', gap: 2 }}>
          <Controller
            name="contato"
            control={control}
            render={({ field }) => (
              <CampoIdentificador id="contato" valor={field.value} aoMudar={field.onChange} aoSair={field.onBlur} erro={erro('contato')} campoRef={field.ref} />
            )}
          />
          <CampoNovaSenha
            registro={register('senha')}
            rotulo={t('conta.senha')}
            erro={erro('senha')}
            dica={t('conta.dicaSenha', { minimo: SENHA_MINIMA })}
          />
          <CampoNovaSenha registro={register('repetida')} rotulo={t('conta.repitaSenha')} erro={erro('repetida')} />
          <Button type="submit" variant="contained" size="large" fullWidth loading={criar.isPending} loadingPosition="start">
            {criar.isPending ? t('conta.criando') : t('conta.criar')}
          </Button>
        </Box>
        <Typography color="text.secondary" sx={{ fontSize: '0.9375rem' }}>
          {t('conta.jaTemConta')}{' '}
          <Link component="button" type="button" onClick={aoEntrar} sx={{ verticalAlign: 'baseline' }}>
            {t('conta.entrar')}
          </Link>
        </Typography>
      </Tela>
    </LayoutLogin>
  )
}
