import { existsSync, readFileSync, statSync } from 'node:fs'
import { fileURLToPath } from 'node:url'
import { expect } from '@playwright/test'

// Os adapters falsos de código gravam cada envio em `api/storage/app/private/codigos-dev.log`
// (CanalFalso, só no ambiente `local`): `<data> <hora> <canal> <finalidade> <destino> <codigo>`.
// O teste marca o tamanho do arquivo antes da ação e espera a linha nova para o destino.

const LOG_PADRAO = fileURLToPath(new URL('../../../api/storage/app/private/codigos-dev.log', import.meta.url))

function caminhoDoLog(): string {
  return process.env.OIKORA_E2E_CODIGOS_LOG ?? LOG_PADRAO
}

/** Posição atual do log; códigos anteriores a ela são ignorados. */
export function marcarLogDeCodigos(): number {
  const caminho = caminhoDoLog()
  return existsSync(caminho) ? statSync(caminho).size : 0
}

function ultimoCodigoDepois(marca: number, destino: string): string | undefined {
  const caminho = caminhoDoLog()
  if (!existsSync(caminho)) return undefined

  const novas = readFileSync(caminho).subarray(marca).toString('utf8').split('\n')
  for (const linha of novas.reverse()) {
    const partes = linha.trim().split(/\s+/)
    const codigo = partes.at(-1)
    if (partes.at(-2) === destino && codigo && /^\d{6}$/.test(codigo)) return codigo
  }
  return undefined
}

/** Espera o worker `codigos` entregar o código ao adapter falso e devolve os 6 dígitos. */
export async function esperarCodigo(marca: number, destino: string): Promise<string> {
  let codigo: string | undefined
  await expect
    .poll(() => (codigo = ultimoCodigoDepois(marca, destino)), {
      message: `código para ${destino} no log dos adapters falsos (${caminhoDoLog()})`,
      timeout: 15_000,
    })
    .toBeDefined()
  return codigo as string
}
