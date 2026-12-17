import type { ComponentType } from 'react'

// Cada tela da feature na entrada `membro` é um arquivo em `rotas/*.tsx` com `export default` de uma
// `RotaDeEscalas`. A coleta é automática: tela nova não mexe no roteador nem no menu. O arquivo da rota fica
// no bundle inicial, então ele só descreve a rota; a tela vem por `carregar`, com import dinâmico (FE-PERF-002).

export interface MenuDaRota {
  /** Chave de tradução com namespace, ex.: `escalas:menu.escala`. */
  rotulo: string
  ordem: number
  /** `lideranca`: só para quem lidera ou monta escala, conforme o `/me` (OIK-ADR-0019 §3). */
  exige?: 'lideranca'
}

export interface RotaDeEscalas {
  /** Caminho dentro de `/membro`, sem barra inicial, ex.: `escalas/$escala`. */
  caminho: string
  /** Sem `menu`, a rota existe mas não aparece na navegação. */
  menu?: MenuDaRota
  carregar: () => Promise<{ default: ComponentType }>
}

/** Rotas em ordem estável: as do menu primeiro, pela ordem declarada; as demais por caminho. */
export function coletarRotas(modulos: Record<string, RotaDeEscalas>): readonly RotaDeEscalas[] {
  const posicao = (rota: RotaDeEscalas): number => rota.menu?.ordem ?? Number.MAX_SAFE_INTEGER
  return Object.values(modulos).sort((a, b) => posicao(a) - posicao(b) || a.caminho.localeCompare(b.caminho))
}

export const rotasDeEscalas = coletarRotas(import.meta.glob<RotaDeEscalas>('./rotas/*.tsx', { eager: true, import: 'default' }))
