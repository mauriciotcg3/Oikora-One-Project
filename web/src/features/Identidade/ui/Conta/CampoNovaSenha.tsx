import FormControl from '@mui/material/FormControl'
import FormHelperText from '@mui/material/FormHelperText'
import FormLabel from '@mui/material/FormLabel'
import InputAdornment from '@mui/material/InputAdornment'
import OutlinedInput from '@mui/material/OutlinedInput'
import type { ReactNode } from 'react'
import type { UseFormRegisterReturn } from 'react-hook-form'
import { IconeCadeado } from '../icones'

interface Props {
  registro: UseFormRegisterReturn
  rotulo: string
  erro?: string
  dica?: string
}

/** Senha nova com o mesmo desenho do campo da tela de login. */
export function CampoNovaSenha({ registro: { ref, name, ...eventos }, rotulo, erro, dica }: Props): ReactNode {
  const apoio = erro ?? dica

  return (
    <FormControl fullWidth error={Boolean(erro)} sx={{ gap: 1 }}>
      <FormLabel htmlFor={name}>{rotulo}</FormLabel>
      <OutlinedInput
        {...eventos}
        id={name}
        name={name}
        type="password"
        inputRef={ref}
        inputProps={{ autoComplete: 'new-password', 'aria-describedby': apoio ? `${name}-dica` : undefined }}
        startAdornment={
          <InputAdornment position="start" sx={{ color: 'text.secondary' }}>
            <IconeCadeado />
          </InputAdornment>
        }
      />
      {apoio ? <FormHelperText id={`${name}-dica`}>{apoio}</FormHelperText> : null}
    </FormControl>
  )
}
