# Oikora One — contexto do projeto para agentes

<!-- Fica no repositório do PRODUTO: quem tem acesso ao produto tem este
contexto. Mudanças por PR, como qualquer código. Com Tracker ligado, o estado
compartilhado das tasks vive nas issues; este arquivo guarda só contexto estável. -->

Project ID: oikora-one
Tracker: github:mauriciotcg3/Oikora-One-Project
Skills: backend, database, frontend
Execution mode: per-spec

Product documentation: docs/product/0001-fundacao-e-pessoas.md (entrada: docs/analise/)
ADRs: docs/adr/ (OIK)
Spec: docs/spec/0001-fundacao-e-pessoas-painel/

Current phase: DEVELOPMENT_IN_PROGRESS
Development authorization: APPROVED (OIK-SPEC-0001 em ondas, 2026-11-08; aprovações anteriores incorporadas ao baseline)
Current owner: Software Engineer

## Convenção Git (opcional)

Branch principal/integração: main protegida por PR (OIK-ADR-0010)
Branch da spec: `feat/spec-0001-fundacao-pessoas` (OIK-ADR-0013)
Padrão de mensagem de commit: Conventional Commits com escopo e onda, ex.: `feat(pessoas): descrição (OIK-SPEC-0001 W3)`

## Pontos quentes

- `package.json` e `pnpm-lock.yaml`
- `compose.yaml`
- `compose-dev.yaml`, `dev.env` e `dev`
- `docs/spec/0001-fundacao-e-pessoas-painel/plan.md`

## Comandos do ambiente (CTX-011)

Só comandos que já rodaram com sucesso, com a duração observada.

Pré-requisitos: Node 26.13.0 e pnpm 12.16.1. Instalar dependências: `pnpm install --frozen-lockfile` (~1 min com cache do pnpm).
Teste focado: `<governança>/scripts/run-quiet.sh pnpm --filter web exec vitest run src/features/Identidade` (~20 s)
Suíte do módulo: `<governança>/scripts/run-quiet.sh pnpm test:web` (~50 s)
Pre-Review Gate do front: `<governança>/scripts/run-quiet.sh pnpm gate` (~1,5 min; inclui `size-limit`, painel ≤ 350 KB e membro ≤ 200 KB gzip).
Subir tudo (Docker): `./dev up -d --build --wait` (~5 min na primeira compilação do MinIO; ~1 min com cache).
No Windows (Git Bash): `export COMPOSE_PATH_SEPARATOR=:` antes do `./dev`; e `infra/minio/docker-entrypoint.sh` precisa estar em LF (com CRLF, o MinIO sai com código 255).
Estado dos serviços: `./dev ps --all` (esperado em dev, via `./dev`: nove serviços — sem `worker-pesadas`, cuja fila `pesadas` o `worker-geral` assume; `api-preparar` encerrado com código 0). Produção/CI (só `versoes.env`, `compose.yaml` puro): dez serviços, com `worker-codigos`, `worker-geral` e `worker-pesadas` separados (U-30).
Smoke da API: `curl -fsS http://localhost:8080/api/v1/saude` (<1 s). Smoke do MinIO: `curl -fsS http://localhost:9000/minio/health/live` (<1 s).
Pre-Review Gate da API (Postgres no ar): `./dev exec -T -e COMPOSER_PROCESS_TIMEOUT=0 api composer gate` (~8 min desde a W7; Pint, PHPStan 8, Pest com 472 testes, Deptrac). Sem `COMPOSER_PROCESS_TIMEOUT=0`, o Pest passa de 300 s desde a W5 e o Composer o interrompe.
Deptrac sozinho: `./dev exec -T api ./vendor/bin/deptrac analyse --no-progress` (<10 s).
Testes focados da W2: `./dev exec -T api ./vendor/bin/pest tests/Feature/Observabilidade tests/LogSeguro tests/Feature/Autorizacao tests/Autorizacao tests/Feature/Pessoas tests/Feature/Avisos tests/Arquitetura` (~60 s).
Migrar o banco de dev depois de migration nova: `./dev exec -T api php artisan migrate --database=pgsql_dono --force` (<5 s).
Teste focado da API: `./dev run --rm --no-deps -T api ./vendor/bin/pest tests/Feature/Identidade` (~15 s).
Teste dos códigos: `./dev run --rm --no-deps -T api ./vendor/bin/pest tests/Feature/Avisos tests/Feature/Identidade` (~40 s).
Testes focados da W1: `./dev exec -T api ./vendor/bin/pest tests/Unit/Autorizacao tests/Feature/Autorizacao tests/Feature/Auditoria tests/Rls/AuditoriaImutavelTest.php tests/Arquitetura/DeclaracoesDeSegurancaTest.php` (~5 s).
Gate do frontend na imagem: `./dev run --rm --no-deps -T web pnpm --filter web gate` (~25 s; 10 testes e build).
Testes focados da W3: `./dev exec -T api ./vendor/bin/pest tests/Feature/Identidade/LoginTest.php tests/Rls/ContasRlsTest.php tests/Feature/Pessoas tests/Contrato` (~60 s).
Testes focados da W4: `./dev exec -T api ./vendor/bin/pest tests/Feature/Avisos tests/Feature/Identidade/OrganizacaoAtivaTest.php tests/Feature/Identidade/ElevacaoPainelTest.php tests/Feature/Pessoas/CadastroRapidoTest.php tests/Feature/Pessoas/DuplicidadeTest.php tests/Feature/Autorizacao tests/Rls/ConcessoesPermissaoRlsTest.php tests/Arquitetura` (~90 s). Front: `pnpm --filter web gate` no host (~1 min; 23 testes, size-limit).
Testes focados da W5: `./dev exec -T api ./vendor/bin/pest tests/Feature/Avisos tests/Feature/Organizacao tests/Feature/Pessoas/FichaTest.php tests/Feature/Pessoas/VinculoSituacaoTest.php tests/Unit/Pessoas tests/Feature/Auditoria` (~2 min). Arquivos privados em dev e testes: disco `arquivos` local servido pelo Laravel com URL assinada (`/api/v1/arquivos/...`); nos testes, apontar `filesystems.disks.arquivos.root` para uma pasta de teste e `Storage::forgetDisk('arquivos')` (o `Storage::fake` troca a URL assinada por uma falsa). Canais reais de aviso: `OIKORA_AVISOS_PROVEDORES=real` com `POSTMARK_REMETENTE_AVISOS`.
Testes focados da W6 (sem a T-19): `./dev exec -T api ./vendor/bin/pest tests/Feature/Identidade/ConviteTest.php tests/Feature/Pessoas/LinhaDoTempoTest.php tests/Feature/Pessoas/RelacionamentosTest.php tests/Feature/Pessoas/FuncoesTest.php tests/Feature/Pessoas/TransferenciaTest.php tests/Arquitetura` (~1,5 min). O `pnpm --filter @oikora/api-contrato gate` compara o `esquema.ts` gerado com o do índice do Git: depois de regerar, `git add` do `openapi.json` e do `esquema.ts` antes do gate. Expirar convites à mão: `./dev exec -T api php artisan convites:expirar` (<5 s).
Testes focados da W7: `./dev exec -T api ./vendor/bin/pest tests/Feature/Avisos/CaixaAvisosTest.php tests/Feature/Avisos/LimiteWhatsappTest.php tests/Feature/Organizacao/ProvisionarOrganizacaoTest.php tests/Feature/Pessoas/ListaPessoasTest.php tests/Feature/Pessoas/MesclagemTest.php tests/Feature/Pessoas/LixeiraTest.php tests/Feature/Pessoas/RemovedorPessoasTest.php tests/Feature/Identidade/ListaAcessosTest.php tests/Arquitetura` (~1,5 min). Não rodar Pest focado com o `composer gate` em paralelo: os dois usam o banco `oikora_teste` e um derruba as tabelas do outro. Provisionar organização fictícia: `./dev exec -T api php artisan oikora:organizacao:provisionar demonstracao --nome="Igreja Demonstração" --admin-nome=Admin --admin-email=admin@oikora.test --operador=dev` (<5 s). Purga da lixeira à mão: `./dev exec -T api php artisan pessoas:purgar-lixeira`.
Testes focados de T-21/T-31 na W8: `./dev exec -T api ./vendor/bin/pest tests/Feature/Avisos/WhatsappNumeroTest.php tests/Feature/Pessoas/ExportacaoTest.php` (~10 s; 5 testes, 47 asserções).
Suíte inteira da API: `./dev exec -T api ./vendor/bin/pest` (~4 min, 300+ testes). PHPStan com mensagens inteiras: `./dev exec -T api ./vendor/bin/phpstan analyse --no-progress --memory-limit=1G --error-format=raw` (~1 min).
Provedores reais de código (T-11): `OIKORA_CODIGOS_PROVEDORES=real` com `POSTMARK_SERVER_TOKEN`, `POSTMARK_REMETENTE`, `META_WHATSAPP_TOKEN`, `META_WHATSAPP_NUMERO_ID` e `TWILIO_CONTA_SID`, `TWILIO_TOKEN`, `TWILIO_SERVICO_SID` (ou `TWILIO_REMETENTE`). Sem a variável, dev e testes ficam nos falsos.
Login pela entrada `painel` (T-16): o corpo do `POST /api/v1/auth/login` leva `entrada: painel`, que já abre a elevação; sem ela, as rotas `/painel/*` respondem 403 `elevacao_necessaria`. Nos testes, `entrarNoPainel()` já faz isso.
Contrato depois de mudar rota ou resposta (T-05): `./dev exec -T api php artisan scramble:export` (~5 s; grava `api/openapi.json`) e `pnpm --filter @oikora/api-contrato gerar` (<1 s; grava `src/esquema.ts`). Versionar os dois. Teste do contrato: `./dev exec -T api ./vendor/bin/pest tests/Contrato` (~10 s). Gate do pacote: `pnpm --filter @oikora/api-contrato gate` (~5 s; regera, compara, `tsc` e Vitest).
Código no dev: o worker `worker-codigos` sobe junto com a API, e os adapters falsos gravam a mensagem em `api/storage/app/private/codigos-dev.log`. Conta fictícia com 2FA: `demo2fa@oikora.test`, senha do seeder. Depois de mudar código do job: `./dev restart worker-codigos`.
Servidor de dev do front com dependência nova (`web/package.json` mudou): `./dev build web`, depois recriar o container que serve o Vite: `docker rm -f <container oikora-one-web-run-…>` e `./dev run -d --no-deps -p 127.0.0.1:5174:5173 web` (~15 s). O `up --build` não substitui um container iniciado com `run`: ele cria outro, parado, e a porta segue na imagem antiga ("Failed to resolve import" no navegador). Só `web/src`, `web/public`, `painel.html` e `vite.config.ts` são montados; o resto (`package.json`, lockfile) vem da imagem. Galeria dos componentes (só dev, sem login): `http://localhost:5174/painel/galeria`.
Jornadas do Playwright (T-45): subir a pilha com `docker compose --env-file versoes.env -f compose.yaml -f compose-dev.yaml -f web/e2e/compose-e2e.yaml up -d --build --wait` (~5 min na primeira vez; define chaves de cifra de teste e elevação ociosa de 1 min), instalar o navegador uma vez com `pnpm --filter web exec playwright install chromium` e rodar `pnpm --filter web e2e` (~4 min, 6 jornadas; a de elevação espera 65 s). `baseURL` padrão `http://127.0.0.1:5173` (sobrescrever com `OIKORA_E2E_URL`); o código de 2FA vem de `api/storage/app/private/codigos-dev.log`.
