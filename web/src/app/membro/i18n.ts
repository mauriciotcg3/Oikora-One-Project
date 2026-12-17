import { escalasPtBR } from '../../features/Escalas'
import { identidadePtBR } from '../../features/Identidade'
import { criarI18n } from '../../shared/i18n'
import { membroPtBR } from './i18n/pt-BR'

export const i18nMembro = criarI18n({ membro: membroPtBR, identidade: identidadePtBR, escalas: escalasPtBR })
