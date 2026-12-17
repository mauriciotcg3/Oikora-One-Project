import { zodResolver } from '@hookform/resolvers/zod'
import Box from '@mui/material/Box'
import Button from '@mui/material/Button'
import TextField from '@mui/material/TextField'
import type { ReactNode } from 'react'
import { useForm } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { z } from 'zod'
import { usePedirVinculo } from '../../model/useVinculo'
import { AvisoErro } from '../partes'

/** Data de hoje no fuso de quem usa, no formato do campo (`AAAA-MM-DD`). */
const hoje = (): string => new Date().toLocaleDateString('sv-SE')

const esquema = z.object({
  nome: z.string().trim().min(2, 'vinculo.nomeCurto').max(120, 'vinculo.nomeCurto'),
  nascimento: z.iso.date('vinculo.nascimentoInvalido').refine((data) => data > '1900-01-01' && data <= hoje(), 'vinculo.nascimentoInvalido'),
  mensagem: z.string().trim().max(500),
})

type Dados = z.infer<typeof esquema>

interface Props {
  igreja: string
  /** A API respondeu que já há pedido ou vínculo (outra aba): relê a situação. */
  aoDecidir: () => void
}

/** Dados que a secretaria usa para achar a pessoa no cadastro; enviados só à igreja escolhida. */
export function FormularioPedido({ igreja, aoDecidir }: Props): ReactNode {
  const { t } = useTranslation('identidade')
  const pedir = usePedirVinculo()
  const { register, handleSubmit, setError, formState } = useForm<Dados>({
    resolver: zodResolver(esquema),
    defaultValues: { nome: '', nascimento: '', mensagem: '' },
  })
  const erro = (campo: keyof Dados): string | undefined => {
    const chave = formState.errors[campo]?.message
    return chave ? t(chave) : undefined
  }

  const enviar = handleSubmit(async ({ nome, nascimento, mensagem }) => {
    const resultado = await pedir.mutateAsync({ igreja, nome, nascimento, ...(mensagem ? { mensagem } : {}) })
    if (resultado === 'decidido') aoDecidir()
    if (resultado === 'nome') setError('nome', { message: 'vinculo.nomeCurto' }, { shouldFocus: true })
    if (resultado === 'nascimento') setError('nascimento', { message: 'vinculo.nascimentoInvalido' }, { shouldFocus: true })
  })

  return (
    <Box component="form" noValidate onSubmit={(evento) => void enviar(evento)} sx={{ display: 'grid', gap: 2 }}>
      {pedir.data === 'falha' && <AvisoErro>{t('vinculo.falhou')}</AvisoErro>}
      {pedir.data === 'igreja' && <AvisoErro>{t('vinculo.igrejaIndisponivel')}</AvisoErro>}
      <TextField {...register('nome')} id="nome" autoComplete="name" label={t('vinculo.nome')} error={Boolean(erro('nome'))} helperText={erro('nome')} />
      <TextField
        {...register('nascimento')}
        id="nascimento"
        type="date"
        autoComplete="bday"
        label={t('vinculo.nascimento')}
        error={Boolean(erro('nascimento'))}
        helperText={erro('nascimento')}
        slotProps={{ inputLabel: { shrink: true }, htmlInput: { max: hoje() } }}
      />
      <TextField {...register('mensagem')} id="mensagem" multiline minRows={2} label={t('vinculo.mensagem')} slotProps={{ htmlInput: { maxLength: 500 } }} />
      <Button type="submit" variant="contained" size="large" loading={pedir.isPending} loadingPosition="start">
        {pedir.isPending ? t('vinculo.enviando') : t('vinculo.enviar')}
      </Button>
    </Box>
  )
}
