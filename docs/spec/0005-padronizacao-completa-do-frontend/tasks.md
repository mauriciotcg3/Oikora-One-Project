# OIK-TASKS-0005: Padronização completa do frontend

**Plano relacionado:** OIK-PLAN-0005
**Data:** 2026-12-06
**Análise de consistência:** Aprovada em 06/12/2026
**Modo de execução:** per-spec

Convenções: aplicar TDD; não duplicar a fundação entregue por OIK-SPEC-0001 T-49…T-56; preservar ownership por módulo; KPI indisponível ou não autorizado nunca vale zero; mudanças de contrato regeneram OpenAPI e o pacote TypeScript; toda tela alterada precisa cobrir claro/escuro, teclado, 320 CSS px e zoom de 400%.

## Ondas

| Onda | Tasks | Checkpoint |
|---|---|---|
| W1 — Linha de base | T-01 | Inventário completo e critérios de conformidade verificáveis |
| W2 — Contratos compartilhados | T-02…T-05 | Página, ações, filtros, listagens e KPIs com um único contrato |
| W3 — Resumos operacionais | T-06…T-08 | APIs modulares de Pessoas, Avisos e Autorização |
| W4 — Dashboard | T-09 | Rota inicial com prioridades, avisos e informações acionáveis |
| W5 — Migração integral | T-10…T-12 | Todas as telas existentes migradas para o padrão |
| W6 — Certificação | T-13 | Cobertura de 100% do inventário e gates finais verdes |

## T-01 — Inventariar telas e definir conformidade
- **Issue:** #89
- **Onda:** W1
- **Depende de:** nenhuma
- **Arquivos de saída:** `docs/ui/inventario-de-telas.md`, `docs/ui/oikora-ui-standard.md`, `web/src/shared/ui/__tests__/inventarioConformidade.test.ts`
- **Status:** Codificada em W1 — inventário 18/18 e gates web verdes em 06/12/2026
- **Detalhe:** [tasks/T-01.md](tasks/T-01.md)

## T-02 — Padronizar página, cabeçalho e ações
- **Issue:** #90
- **Onda:** W2
- **Depende de:** T-01
- **Arquivos de saída:** `web/src/shared/ui/PaginaDoPainel/**`, `web/src/shared/ui/GrupoDeAcoes/**`, `web/src/shared/ui/index.ts`, `web/src/shared/ui/__tests__/paginaEAcoes.test.tsx`, `docs/ui/oikora-ui-standard.md`
- **Status:** Codificada em W2 — página e ações responsivas com semântica coberta em 06/12/2026
- **Detalhe:** [tasks/T-02.md](tasks/T-02.md)

## T-03 — Padronizar filtros e vocabulário de ações
- **Issue:** #91
- **Onda:** W2
- **Depende de:** T-02
- **Arquivos de saída:** `web/src/shared/ui/FiltrosNaUrl/**`, `web/src/shared/ui/__tests__/filtrosPadrao.test.tsx`, `docs/ui/oikora-ui-standard.md`
- **Status:** Codificada em W2 — filtros ativos e URL como fonte única cobertos em 06/12/2026
- **Detalhe:** [tasks/T-03.md](tasks/T-03.md)

## T-04 — Padronizar listagens responsivas
- **Issue:** #92
- **Onda:** W2
- **Depende de:** T-03
- **Arquivos de saída:** `web/src/shared/ui/TabelaDeRegistros/**`, `web/src/shared/ui/__tests__/listagensPadrao.test.tsx`, `docs/ui/oikora-ui-standard.md`
- **Status:** Codificada em W2 — estados e reflow das listagens cobertos em 06/12/2026
- **Detalhe:** [tasks/T-04.md](tasks/T-04.md)

## T-05 — Criar contrato visual dos KPIs
- **Issue:** #93
- **Onda:** W2
- **Depende de:** T-04
- **Arquivos de saída:** `web/src/shared/ui/IndicadorOperacional/**`, `web/src/shared/ui/RegiaoDePrioridades/**`, `web/src/shared/ui/index.ts`, `web/src/shared/ui/__tests__/indicadores.test.tsx`, `docs/ui/oikora-ui-standard.md`
- **Status:** Codificada em W2 — indicadores e prioridades acessíveis cobertos em 06/12/2026
- **Detalhe:** [tasks/T-05.md](tasks/T-05.md)

## T-06 — Expor resumo operacional de Pessoas
- **Issue:** #94
- **Onda:** W3
- **Depende de:** T-05
- **Arquivos de saída:** `api/app/Modules/Pessoas/Application/Consultas/ResumoOperacionalPessoas.php`, `api/app/Modules/Pessoas/Infrastructure/Consultas/ResumoOperacionalPessoasPostgres.php`, `api/app/Modules/Pessoas/Presentation/ResumoOperacionalController.php`, `api/app/Modules/Pessoas/Presentation/rotas-painel.php`, `api/tests/Feature/Pessoas/ResumoOperacionalTest.php`, `api/openapi.json`, `packages/api-contrato/src/esquema.ts`
- **Status:** Codificada em W3 — resumo de Pessoas respeita alcance e capacidades em 06/12/2026
- **Detalhe:** [tasks/T-06.md](tasks/T-06.md)

## T-07 — Expor resumo operacional de Avisos
- **Issue:** #95
- **Onda:** W3
- **Depende de:** T-06
- **Arquivos de saída:** `api/app/Modules/Avisos/Application/ResumoOperacionalAvisos.php`, `api/app/Modules/Avisos/Presentation/ResumoOperacionalController.php`, `api/app/Modules/Avisos/Presentation/rotas-caixa.php`, `api/tests/Feature/Avisos/ResumoOperacionalTest.php`, `api/openapi.json`, `packages/api-contrato/src/esquema.ts`
- **Status:** Codificada em W3 — resumo da caixa contabiliza apenas avisos da conta atual em 06/12/2026
- **Detalhe:** [tasks/T-07.md](tasks/T-07.md)

## T-08 — Expor resumo operacional de Autorizações
- **Issue:** #96
- **Onda:** W3
- **Depende de:** T-07
- **Arquivos de saída:** `api/app/Modules/Autorizacao/Application/Solicitacoes/ResumoOperacionalSolicitacoes.php`, `api/app/Modules/Autorizacao/Presentation/ResumoOperacionalController.php`, `api/app/Modules/Autorizacao/Presentation/rotas-painel.php`, `api/tests/Feature/Autorizacao/ResumoOperacionalSolicitacoesTest.php`, `api/openapi.json`, `packages/api-contrato/src/esquema.ts`
- **Status:** Codificada em W3 — pendências consideram poder de decisão e teto antiescalada em 06/12/2026
- **Detalhe:** [tasks/T-08.md](tasks/T-08.md)

## T-09 — Transformar o início em dashboard operacional
- **Issue:** #97
- **Onda:** W4
- **Depende de:** T-05, T-06, T-07, T-08
- **Arquivos de saída:** `web/src/app/painel/InicioPainel.tsx`, `web/src/app/painel/i18n/pt-BR.ts`, `web/src/app/painel/__tests__/inicioDashboard.test.tsx`, `web/src/features/Pessoas/resumo/**`, `web/src/features/Avisos/resumo/**`, `web/src/features/Autorizacao/resumo/**`, `web/src/features/{Pessoas,Avisos,Autorizacao}/index.ts`
- **Status:** Codificada em W4 — dashboard operacional por organização, capacidade e falha isolada em 07/12/2026
- **Detalhe:** [tasks/T-09.md](tasks/T-09.md)

## T-10 — Migrar Pessoas e Organização
- **Issue:** #98
- **Onda:** W5
- **Depende de:** T-03, T-04, T-09
- **Arquivos de saída:** `web/src/features/Pessoas/ui/**`, `web/src/features/Pessoas/i18n/pt-BR.ts`, `web/src/features/Pessoas/__tests__/**`, `web/src/features/Organizacao/ui/**`, `web/src/features/Organizacao/i18n/pt-BR.ts`, `web/src/features/Organizacao/__tests__/**`, `docs/spec/0005-padronizacao-completa-do-frontend/evidencias/T-10.md`
- **Status:** Codificada em W5 — Pessoas e Organização migradas e relacionadas ao inventário em 07/12/2026
- **Detalhe:** [tasks/T-10.md](tasks/T-10.md)

## T-11 — Migrar Avisos, Autorizações e Auditoria
- **Issue:** #99
- **Onda:** W5
- **Depende de:** T-03, T-04, T-09
- **Arquivos de saída:** `web/src/features/Avisos/{ui,i18n,__tests__}/**`, `web/src/features/Autorizacao/{ui,i18n,__tests__}/**`, `web/src/features/Auditoria/{ui,i18n,__tests__}/**`, `web/src/app/painel/{PaginaAuditoria.tsx,PaginaSolicitacoes.tsx}`, `docs/spec/0005-padronizacao-completa-do-frontend/evidencias/T-11.md`
- **Status:** Codificada em W5 — Avisos, Autorizações e Auditoria migrados e relacionados ao inventário em 07/12/2026
- **Detalhe:** [tasks/T-11.md](tasks/T-11.md)

## T-12 — Migrar Identidade, shell e telas remanescentes
- **Issue:** #100
- **Onda:** W5
- **Depende de:** T-02, T-09
- **Arquivos de saída:** `web/src/features/Identidade/{ui,i18n,__tests__}/**`, `web/src/app/painel/{Shell.tsx,Navegacao.tsx,roteador.tsx,i18n/pt-BR.ts,__tests__/**}`, `docs/spec/0005-padronizacao-completa-do-frontend/evidencias/T-12.md`
- **Status:** Codificada em W5 — Identidade, shell e rotas remanescentes migrados e relacionados ao inventário em 07/12/2026
- **Detalhe:** [tasks/T-12.md](tasks/T-12.md)

## T-13 — Certificar padronização completa
- **Issue:** #101
- **Onda:** W6
- **Depende de:** T-10, T-11, T-12
- **Arquivos de saída:** `docs/ui/inventario-de-telas.md`, `docs/ui/oikora-ui-standard.md`, `web/src/shared/ui/__tests__/conformidadeGlobal.test.tsx`, `docs/spec/0005-padronizacao-completa-do-frontend/evidencias.md`
- **Status:** Codificada em W6 — 18/18 rotas certificadas, gate global e gates finais verdes em 07/12/2026
- **Detalhe:** [tasks/T-13.md](tasks/T-13.md)

## Notas de execução

- Executar `python3 /home/thiagonascimento/Desktop/pessoal/.ai/scripts/issue.py check-tasks docs/spec/0005-padronizacao-completa-do-frontend/tasks.md` antes de liberar.
- As tasks são atômicas; no modo per-spec, o review e os gates são consolidados ao fim de cada onda.
- Toda mudança visível começa por teste comportamental em falha (Red); endpoints começam por teste de feature em falha.
- Decisão arquitetural não prevista, agregação backend entre módulos ou nova biblioteca estrutural: parar e acionar `adr-arquitetura`.
