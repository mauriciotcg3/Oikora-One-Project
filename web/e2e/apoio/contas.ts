// Contas e dados fictícios usados pelas jornadas (OIK-ADR-0011 §4: só dados gerados por seeder).
// O `E2eSeeder` da API cria o que não vem do `DatabaseSeeder`/`DemonstracaoSeeder`.

export interface ContaE2e {
  identificador: string
  senha: string
  /** A conta tem 2FA por e-mail: o login pede o código que o adapter falso grava no log. */
  doisFatores: boolean
}

const SENHA_DOS_SEEDERS = 'oikora123'

/** Administrador com 2FA por e-mail e acesso a duas organizações (E2eSeeder). */
export const administrador: ContaE2e = {
  identificador: 'admin.e2e@oikora.test',
  senha: SENHA_DOS_SEEDERS,
  doisFatores: true,
}

/** Secretaria da Igreja Norte, sem nenhuma permissão de saúde (DemonstracaoSeeder). */
export const secretaria: ContaE2e = {
  identificador: 'secretaria@oikora.test',
  senha: SENHA_DOS_SEEDERS,
  doisFatores: false,
}

export const organizacoes = {
  demonstracao: 'Igreja Demonstração',
  segunda: 'Comunidade E2E',
} as const

/** Pessoa da Igreja Norte com tipo sanguíneo preenchido (E2eSeeder sobre o DemonstracaoSeeder). */
export const pessoaComSaude = {
  nome: 'Fernanda Ribeiro',
  tipoSanguineo: 'O+',
} as const
