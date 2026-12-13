import { defineConfig, devices } from '@playwright/test'

// Jornadas críticas do painel (T-45; OIK-ADR-0010 §5 e §7): rodam contra a pilha do Docker Compose
// (`./dev up`), com a API real, PostgreSQL e os dados fictícios do seeder. A pilha sobe fora daqui.
// As jornadas dividem o mesmo banco e as mesmas contas: uma por vez.
const noCi = process.env.CI === 'true'

export default defineConfig({
  testDir: './e2e',
  fullyParallel: false,
  workers: 1,
  forbidOnly: noCi,
  retries: noCi ? 1 : 0,
  timeout: 60_000,
  // A API no Docker sobre pasta do Windows leva ~2 s por pedido; 5 s (o padrão) não cobre login + /me.
  expect: { timeout: 15_000 },
  reporter: noCi ? [['list'], ['html', { open: 'never' }]] : [['list']],
  use: {
    // 127.0.0.1, como o compose publica o `web`: `localhost` pode cair em outro serviço no [::1]:5173.
    baseURL: process.env.OIKORA_E2E_URL ?? 'http://127.0.0.1:5173',
    locale: 'pt-BR',
    timezoneId: 'America/Sao_Paulo',
    trace: 'retain-on-failure',
    screenshot: 'only-on-failure',
  },
  projects: [{ name: 'chromium', use: { ...devices['Desktop Chrome'] } }],
})
