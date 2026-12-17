import react from '@vitejs/plugin-react'
import { loadEnv, type Connect, type Plugin } from 'vite'
import { configDefaults, defineConfig } from 'vitest/config'

// Cada entrada é uma SPA (OIK-ADR-0006 §1): /painel e /painel/* servem painel.html; /membro, membro.html.
const reescreverEntradas: Connect.NextHandleFunction = (req, _res, next) => {
  const entrada = /^\/(painel|membro)(\/[^.?]*)?(\?.*)?$/.exec(req.url ?? '')?.[1]
  if (entrada) req.url = `/${entrada}.html`
  next()
}

function entradasSpa(): Plugin {
  return {
      name: 'oikora-entradas-spa',
      configureServer: (server) => void server.middlewares.use(reescreverEntradas),
      configurePreviewServer: (server) => void server.middlewares.use(reescreverEntradas),
  }
}

export default defineConfig(({ mode }) => {
  const ambiente = loadEnv(mode, '.', '')
  const api = ambiente.API_PROXY

  return {
  plugins: [react(), entradasSpa()],
  appType: 'mpa',
  server: {
    // Mesma origem para front e API: a sessão vem em cookie (OIK-ADR-0003 §9).
    proxy: api ? { '/api': api, '/sanctum': api } : undefined,
    // No Docker com pasta do Windows, o container não recebe os eventos de arquivo alterado.
    watch: ambiente.OBSERVAR_POR_POLLING === 'true' ? { usePolling: true, interval: 300 } : undefined,
  },
  build: {
    rollupOptions: { input: { painel: 'painel.html', membro: 'membro.html' } },
  },
  test: {
    environment: 'jsdom',
    setupFiles: ['./src/test/setup.ts'],
    // `e2e/` é do Playwright (T-45), não do Vitest.
    exclude: [...configDefaults.exclude, 'e2e/**'],
    css: false,
    restoreMocks: true,
    // Os arquivos rodam em paralelo e a primeira renderização com MUI é lenta; 5 s oscilava (login, shell).
    testTimeout: 15_000,
  },
  }
})
