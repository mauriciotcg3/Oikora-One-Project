# OIK-TASKS-0006: Escalas de voluntários

**Plano relacionado:** OIK-PLAN-0006 (`plan.md`)
**Data:** 2026-12-07
**Análise de consistência:** Aprovada em 2026-12-07 (pontos aceitos pelo usuário; ❓ das tasks perguntados antes do Red de cada uma)
**Modo de execução:** per-spec (`docs/agents/project.md`)

Convenções: caminhos relativos à raiz do `Oikora-One-Project`. Backend em Pest com PostgreSQL real e o papel `oikora_app`; frontend em Vitest + RTL + MSW. `RN-NN` = regra da `spec.md`. Cada task tem o detalhe e o Context Pack em `tasks/T-NN.md`. Rotas, migrations, ouvintes, rotinas e fontes de pendência de Escalas e Programação são descobertos por varredura (T-04), então tasks diferentes criam arquivos próprios em vez de editar um registro comum. Contrato OpenAPI/`api-contrato` e `docs/modules/<modulo>.md` são atualizados no checkpoint de cada onda, não por task.

## Ondas de execução

As ondas seguem as dependências; dentro de uma onda as tasks não compartilham arquivo de saída. O roteador do painel é alterado em cadeia (vínculos → programação → ministérios → relatórios → clima → organograma).

| Onda | Tasks | Checkpoint |
|---|---|---|
| W1 | T-01, T-02, T-03, T-04 | Catálogos (permissões, auditoria, avisos), grupo `membro` e esqueleto de Programação e Escalas |
| W2 | T-05, T-06, T-07 | Pedido de vínculo; cultos, dias sem culto e agenda; ministérios com cargos e liderança |
| W3 | T-08, T-09, T-10, T-11 | Programação fixa; delegação e `/me`; funções e membros; entrada web `membro` |
| W4 | T-12, T-13, T-14 | Escala por culto publicável; pedidos de vínculo no painel; telas do ministério do líder |
| W5 | T-15, T-16, T-17, T-18, T-19, T-20, T-21 | Conflitos, opção Escala, presença, reações, equipes, aniversários e repertório (API); agenda no painel |
| W6 | T-22, T-23, T-24, T-25, T-26, T-27, T-28, T-29, T-30, T-31 | Sugestão, pesquisa, substituição, cobrança, pendências, domingo e relatórios (API); ministérios no painel; telas Escala e montar escala |
| W7 | T-32, T-33, T-34, T-35, T-36, T-37, T-38, T-39 | Mês, piloto, troca, vagas, engajamento, mensal e clima (API); domingo e relatórios (web) |
| W8 | T-40, T-41, T-42, T-43, T-44 | Telas restantes do líder e do membro; clima, alcance e compartilhamento |
| W9 | T-45, T-46 | Organograma (bloqueada por P2 OPEN-005) e jornadas no Playwright |

## T-01 — Base da área do membro na API (grupo `membro` e ator membro)
- **Issue:** #115
- **Onda:** W1
- **Depende de:** nenhuma
- **Arquivos de saída:** `api/app/Modules/Identidade/IdentidadeServiceProvider.php`, `api/app/Modules/Identidade/Presentation/AtorMembro.php`, `api/app/Modules/Identidade/Presentation/rotas-membro.php`, `api/app/Modules/Identidade/Contracts/AcessoDeMembro.php`, `api/app/Modules/Identidade/Infrastructure/AcessoDeMembroPostgres.php`, `api/tests/Feature/Identidade/AreaMembroTest.php`
- **Status:** Codificada em W1 — grupo `membro`, `AtorMembro` e Contract `AcessoDeMembro`; `composer gate` verde em 10/12/2026
- **Detalhe:** [tasks/T-01.md](tasks/T-01.md)

## T-02 — Catálogos: permissões, papéis prontos e eventos de auditoria das escalas
- **Issue:** #116
- **Onda:** W1
- **Depende de:** nenhuma
- **Arquivos de saída:** `api/app/Modules/Autorizacao/Domain/Permissao.php`, `api/app/Modules/Autorizacao/Application/CriarPapeisProntos.php`, `api/app/Modules/Autorizacao/Infrastructure/Database/Migrations/2026_12_08_000100_permissoes_escalas_nos_papeis_prontos.php`, `api/app/Modules/Auditoria/Domain/EventoAuditoria.php`, `api/tests/Feature/Autorizacao/PermissoesEscalasTest.php`
- **Status:** Codificada em W1 — permissões, papéis prontos e eventos de auditoria; `composer gate` verde em 10/12/2026
- **Detalhe:** [tasks/T-02.md](tasks/T-02.md)

## T-03 — Tipos de aviso das escalas e seus textos
- **Issue:** #117
- **Onda:** W1
- **Depende de:** nenhuma
- **Arquivos de saída:** `api/app/Modules/Avisos/Domain/TipoAviso.php`, `api/app/Modules/Avisos/Infrastructure/TextosDeAviso.php`, `api/app/Modules/Avisos/Application/TextosDaCaixa.php`, `api/tests/Feature/Avisos/TiposAvisoEscalasTest.php`
- **Status:** Codificada em W1 — 29 tipos de aviso com texto e destino; `composer gate` verde em 10/12/2026
- **Detalhe:** [tasks/T-03.md](tasks/T-03.md)

## T-04 — Esqueleto dos módulos Programação e Escalas (providers, rotas por varredura, rotinas)
- **Issue:** #118
- **Onda:** W1
- **Depende de:** nenhuma
- **Arquivos de saída:** `api/bootstrap/providers.php`, `api/routes/console.php`, `api/app/Modules/Programacao/ProgramacaoServiceProvider.php`, `api/app/Modules/Escalas/EscalasServiceProvider.php`, `api/app/Modules/Programacao/Infrastructure/Rotina.php`, `api/app/Modules/Escalas/Infrastructure/Rotina.php`, `api/app/Modules/Programacao/Infrastructure/Console/RodarRotinas.php`, `api/app/Modules/Escalas/Infrastructure/Console/RodarRotinas.php`, `api/tests/Arquitetura/FronteirasEscalasTest.php`, `api/tests/Feature/Escalas/EsqueletoTest.php`
- **Status:** Codificada em W1 — módulos com varredura, rotinas e fronteiras; `composer gate` verde em 10/12/2026
- **Detalhe:** [tasks/T-04.md](tasks/T-04.md)

## T-05 — Pedido de vínculo à igreja (API)
- **Issue:** #119
- **Onda:** W2
- **Depende de:** T-01, T-02, T-03
- **Arquivos de saída:** `api/app/Modules/Identidade/Application/Vinculos/`, `api/app/Modules/Identidade/Presentation/PedidosVinculoController.php`, `api/app/Modules/Identidade/Presentation/rotas-conta.php`, `api/app/Modules/Identidade/Presentation/rotas-painel.php`, `api/app/Modules/Identidade/Infrastructure/PedidosVinculoPostgres.php`, `api/app/Modules/Identidade/Infrastructure/Database/Migrations/2026_12_08_000500_criar_pedidos_vinculo.php`, `api/app/Modules/Organizacao/Contracts/IgrejasPublicas.php`, `api/app/Modules/Organizacao/Infrastructure/IgrejasPublicasPostgres.php`, `api/app/Modules/Organizacao/OrganizacaoServiceProvider.php`, `api/tests/Feature/Identidade/PedidoVinculoTest.php`, `api/tests/Rls/PedidosVinculoRlsTest.php`
- **Status:** Codificada em W2 — busca pública de igrejas, pedido pela conta e decisão no painel; `composer gate` verde em 15/12/2026
- **Detalhe:** [tasks/T-05.md](tasks/T-05.md)

## T-06 — Programação: cultos, feriados, dias sem culto e agenda (API)
- **Issue:** #120
- **Onda:** W2
- **Depende de:** T-02, T-03, T-04
- **Arquivos de saída:** `api/app/Modules/Programacao/Domain/`, `api/app/Modules/Programacao/Application/Cultos/`, `api/app/Modules/Programacao/Application/DiasBloqueados/`, `api/app/Modules/Programacao/Contracts/Cultos.php`, `api/app/Modules/Programacao/Contracts/Eventos/`, `api/app/Modules/Programacao/Infrastructure/CultosPostgres.php`, `api/app/Modules/Programacao/Infrastructure/DiasBloqueadosPostgres.php`, `api/app/Modules/Programacao/Infrastructure/Database/Migrations/2026_12_08_000600_criar_cultos_e_dias_bloqueados.php`, `api/app/Modules/Programacao/Presentation/rotas-painel-cultos.php`, `api/app/Modules/Programacao/Presentation/CultosController.php`, `api/tests/Feature/Programacao/CultosTest.php`, `api/tests/Unit/Programacao/FeriadosTest.php`, `api/tests/Rls/ProgramacaoRlsTest.php`
- **Status:** Codificada em W2 — cultos, dias sem culto, feriados e agenda; Contract `Cultos` e eventos; `composer gate` verde em 15/12/2026
- **Detalhe:** [tasks/T-06.md](tasks/T-06.md)

## T-07 — Escalas: ministérios, hierarquia, cargos, ocupação e Contract de liderança
- **Issue:** #121
- **Onda:** W2
- **Depende de:** T-01, T-02, T-03, T-04
- **Arquivos de saída:** `api/app/Modules/Escalas/Domain/Estrutura/`, `api/app/Modules/Escalas/Application/Estrutura/Ministerios/`, `api/app/Modules/Escalas/Application/Estrutura/Cargos/`, `api/app/Modules/Escalas/Application/Estrutura/ExcluirMinisterio.php`, `api/app/Modules/Escalas/Contracts/LiderancaDeMinisterio.php`, `api/app/Modules/Escalas/Infrastructure/Estrutura/LiderancaDeMinisterioPostgres.php`, `api/app/Modules/Escalas/Infrastructure/Estrutura/MinisteriosPostgres.php`, `api/app/Modules/Escalas/Infrastructure/Estrutura/CargosPostgres.php`, `api/app/Modules/Escalas/Infrastructure/Database/Migrations/2026_12_08_000700_criar_ministerios_cargos_e_membros.php`, `api/app/Modules/Escalas/Presentation/Estrutura/rotas-painel-ministerios.php`, `api/app/Modules/Escalas/Presentation/Estrutura/MinisteriosController.php`, `api/app/Modules/Escalas/Presentation/Estrutura/CargosController.php`, `api/app/Modules/Escalas/Presentation/AutorizarLideranca.php`, `api/tests/Feature/Escalas/MinisteriosTest.php`, `api/tests/Feature/Escalas/LiderancaTest.php`, `api/tests/Rls/EscalasEstruturaRlsTest.php`
- **Status:** Codificada em W2 — ministérios, cargos e ocupantes; Contract `LiderancaDeMinisterio` e `AutorizarLideranca`; `composer gate` verde em 15/12/2026
- **Detalhe:** [tasks/T-07.md](tasks/T-07.md)

## T-08 — Programação fixa e geração mensal de cultos
- **Issue:** #122
- **Onda:** W3
- **Depende de:** T-06
- **Arquivos de saída:** `api/app/Modules/Programacao/Domain/ProgramacaoFixa/`, `api/app/Modules/Programacao/Application/ProgramacaoFixa/`, `api/app/Modules/Programacao/Infrastructure/ProgramacoesFixasPostgres.php`, `api/app/Modules/Programacao/Infrastructure/Rotinas/GerarCultosDoMes.php`, `api/app/Modules/Programacao/Infrastructure/Database/Migrations/2026_12_08_000800_criar_programacoes_fixas.php`, `api/app/Modules/Programacao/Presentation/rotas-painel-programacao-fixa.php`, `api/app/Modules/Programacao/Presentation/ProgramacaoFixaController.php`, `api/tests/Feature/Programacao/ProgramacaoFixaTest.php`, `api/tests/Unit/Programacao/RecorrenciaTest.php`
- **Status:** Codificada em W3 — programação fixa, prévia e geração mensal; em revisão desde 17/12/2026
- **Detalhe:** [tasks/T-08.md](tasks/T-08.md)

## T-09 — Delegação de "criar escala" e liderança no `/me`
- **Issue:** #123
- **Onda:** W3
- **Depende de:** T-01, T-07
- **Arquivos de saída:** `api/app/Modules/Escalas/Application/Estrutura/Delegacoes/`, `api/app/Modules/Escalas/Infrastructure/Estrutura/LiderancaDeMinisterioPostgres.php`, `api/app/Modules/Escalas/Infrastructure/Estrutura/DelegacoesPostgres.php`, `api/app/Modules/Escalas/Infrastructure/Database/Migrations/2026_12_08_000900_criar_delegacoes_escala.php`, `api/app/Modules/Escalas/Presentation/Estrutura/rotas-membro-delegacoes.php`, `api/app/Modules/Escalas/Presentation/Estrutura/DelegacoesController.php`, `api/app/Modules/Identidade/Presentation/MeController.php`, `api/tests/Feature/Escalas/DelegacaoTest.php`, `api/tests/Feature/Identidade/MeLiderancaTest.php`
- **Status:** Codificada em W3 — delegação de "criar escala" e liderança no `/me`; em revisão desde 17/12/2026
- **Detalhe:** [tasks/T-09.md](tasks/T-09.md)

## T-10 — Funções, membros do ministério, habilidades e regras de serviço
- **Issue:** #124
- **Onda:** W3
- **Depende de:** T-07
- **Arquivos de saída:** `api/app/Modules/Escalas/Application/Estrutura/Membros/`, `api/app/Modules/Escalas/Application/Estrutura/Funcoes/`, `api/app/Modules/Escalas/Domain/Estrutura/RegraDeServico.php`, `api/app/Modules/Escalas/Infrastructure/Estrutura/Membros/`, `api/app/Modules/Escalas/Infrastructure/Database/Migrations/2026_12_08_001000_criar_funcoes_habilidades_e_regras.php`, `api/app/Modules/Escalas/Presentation/Estrutura/rotas-membro-equipe-ministerio.php`, `api/app/Modules/Escalas/Presentation/Estrutura/rotas-painel-membros.php`, `api/app/Modules/Escalas/Presentation/Estrutura/MembrosController.php`, `api/app/Modules/Escalas/Presentation/Estrutura/FuncoesController.php`, `api/app/Modules/Pessoas/Contracts/ExibicaoDaPessoa.php`, `api/app/Modules/Pessoas/Infrastructure/ExibicaoDaPessoaPostgres.php`, `api/app/Modules/Pessoas/PessoasServiceProvider.php`, `api/tests/Feature/Escalas/MembrosFuncoesTest.php`, `api/tests/Feature/Escalas/RegrasServicoTest.php`
- **Status:** Codificada em W3 — funções, membros, habilidades e regras de serviço; em revisão desde 17/12/2026
- **Detalhe:** [tasks/T-10.md](tasks/T-10.md)

## T-11 — Entrada web `membro`: login, criar conta e pedido de vínculo
- **Issue:** #125
- **Onda:** W3
- **Depende de:** T-01, T-05
- **Arquivos de saída:** `web/membro.html`, `web/src/app/membro/`, `web/vite.config.ts`, `web/.size-limit.js`, `compose.yaml`, `web/src/features/Identidade/ui/Conta/`, `web/src/features/Identidade/ui/PedidoVinculo/`, `web/src/features/Identidade/api/conta.ts`, `web/src/features/Identidade/index.ts`, `web/src/features/Escalas/index.ts`, `web/src/features/Escalas/rotas.ts`, `web/src/app/membro/__tests__/raiz.test.tsx`, `web/src/features/Identidade/__tests__/CriarContaVinculo.test.tsx`
- **Status:** Codificada em W3 — entrada web `membro`, com login, criar conta e pedido de vínculo; em revisão desde 17/12/2026
- **Detalhe:** [tasks/T-11.md](tasks/T-11.md)

## T-12 — Escala por culto: rascunho, publicação, cópia, consolidada e alterações
- **Issue:** #126
- **Onda:** W4
- **Depende de:** T-06, T-09, T-10
- **Arquivos de saída:** `api/app/Modules/Escalas/Domain/Montagem/Escala.php`, `api/app/Modules/Escalas/Application/Montagem/Escala/`, `api/app/Modules/Escalas/Infrastructure/Montagem/EscalasPostgres.php`, `api/app/Modules/Escalas/Infrastructure/Database/Migrations/2026_12_08_001300_criar_escalas_itens_e_alteracoes.php`, `api/app/Modules/Escalas/Presentation/Montagem/rotas-membro-escala-culto.php`, `api/app/Modules/Escalas/Presentation/Montagem/EscalaCultoController.php`, `api/app/Modules/Escalas/Application/Estrutura/ExcluirMinisterio.php`, `api/app/Modules/Escalas/Application/Estrutura/Funcoes/ExcluirFuncao.php`, `api/tests/Feature/Escalas/EscalaCultoTest.php`, `api/tests/Rls/EscalasMontagemRlsTest.php`
- **Status:** Pendente
- **Detalhe:** [tasks/T-12.md](tasks/T-12.md)

## T-13 — Painel: pedidos de vínculo
- **Issue:** #127
- **Onda:** W4
- **Depende de:** T-05, T-11
- **Arquivos de saída:** `web/src/features/Identidade/ui/PedidosVinculo/`, `web/src/features/Identidade/api/pedidosVinculo.ts`, `web/src/features/Identidade/__tests__/PedidosVinculo.test.tsx`, `web/src/features/Identidade/index.ts`, `web/src/app/painel/roteador.tsx`, `web/src/app/painel/Navegacao.tsx`, `web/src/app/painel/capacidades.ts`
- **Status:** Pendente
- **Detalhe:** [tasks/T-13.md](tasks/T-13.md)

## T-14 — Liderança: painel do ministério (membros, funções, habilidades, regras e delegações)
- **Issue:** #128
- **Onda:** W4
- **Depende de:** T-09, T-10, T-11
- **Arquivos de saída:** `web/src/features/Escalas/rotas/lideranca-ministerio.tsx`, `web/src/features/Escalas/ui/lideranca-ministerio/`, `web/src/features/Escalas/api/lideranca-ministerio.ts`, `web/src/features/Escalas/mocks/lideranca-ministerio.ts`, `web/src/features/Escalas/i18n/lideranca-ministerio.ts`, `web/src/features/Escalas/__tests__/lideranca-ministerio.test.tsx`, `web/src/features/Escalas/model/lideranca.ts`
- **Status:** Pendente
- **Detalhe:** [tasks/T-14.md](tasks/T-14.md)

## T-15 — Indisponibilidade e motor de conflitos (candidatos)
- **Issue:** #129
- **Onda:** W5
- **Depende de:** T-12
- **Arquivos de saída:** `api/app/Modules/Escalas/Domain/Montagem/Conflitos.php`, `api/app/Modules/Escalas/Application/Montagem/Candidatos/`, `api/app/Modules/Escalas/Application/Resposta/Indisponibilidades/`, `api/app/Modules/Escalas/Infrastructure/Resposta/IndisponibilidadesPostgres.php`, `api/app/Modules/Escalas/Infrastructure/Database/Migrations/2026_12_08_001400_criar_indisponibilidades.php`, `api/app/Modules/Escalas/Presentation/Montagem/rotas-membro-candidatos.php`, `api/app/Modules/Escalas/Presentation/Resposta/rotas-membro-indisponibilidades.php`, `api/app/Modules/Escalas/Presentation/Montagem/CandidatosController.php`, `api/app/Modules/Escalas/Presentation/Resposta/IndisponibilidadesController.php`, `api/tests/Unit/Escalas/ConflitosTest.php`, `api/tests/Feature/Escalas/CandidatosTest.php`, `api/tests/Feature/Escalas/IndisponibilidadeTest.php`
- **Status:** Pendente
- **Detalhe:** [tasks/T-15.md](tasks/T-15.md)

## T-16 — Opção "Escala" na API: minhas escalas, escala do ministério e resposta
- **Issue:** #130
- **Onda:** W5
- **Depende de:** T-12
- **Arquivos de saída:** `api/app/Modules/Escalas/Application/Resposta/MinhasEscalas/`, `api/app/Modules/Escalas/Application/Resposta/Responder/`, `api/app/Modules/Escalas/Presentation/Resposta/rotas-membro-escala.php`, `api/app/Modules/Escalas/Presentation/Resposta/MinhasEscalasController.php`, `api/tests/Feature/Escalas/OpcaoEscalaTest.php`
- **Status:** Pendente
- **Detalhe:** [tasks/T-16.md](tasks/T-16.md)

## T-17 — Presença manual do culto
- **Issue:** #131
- **Onda:** W5
- **Depende de:** T-12
- **Arquivos de saída:** `api/app/Modules/Escalas/Application/Domingo/Presenca/`, `api/app/Modules/Escalas/Presentation/Domingo/rotas-membro-presenca.php`, `api/app/Modules/Escalas/Presentation/Domingo/PresencaController.php`, `api/tests/Feature/Escalas/PresencaTest.php`
- **Status:** Pendente
- **Detalhe:** [tasks/T-17.md](tasks/T-17.md)

## T-18 — Reações: culto cancelado ou alterado, ministério desativado e Pessoa que saiu da igreja
- **Issue:** #132
- **Onda:** W5
- **Depende de:** T-12
- **Arquivos de saída:** `api/app/Modules/Pessoas/Contracts/Eventos/PessoaSaiuDaIgreja.php`, `api/app/Modules/Pessoas/Application/Actions/AlterarSituacaoAction.php`, `api/app/Modules/Pessoas/Application/Transferencias/AprovarTransferenciaAction.php`, `api/app/Modules/Pessoas/Application/Actions/ExcluirPessoaAction.php`, `api/app/Modules/Escalas/Application/Estrutura/Reacoes/`, `api/app/Modules/Escalas/Application/Montagem/Reacoes/`, `api/tests/Feature/Escalas/ReacoesTest.php`, `api/tests/Feature/Pessoas/PessoaSaiuDaIgrejaTest.php`
- **Status:** Pendente
- **Detalhe:** [tasks/T-18.md](tasks/T-18.md)

## T-19 — Equipes fixas
- **Issue:** #133
- **Onda:** W5
- **Depende de:** T-12
- **Arquivos de saída:** `api/app/Modules/Escalas/Application/Montagem/Equipes/`, `api/app/Modules/Escalas/Infrastructure/Montagem/EquipesPostgres.php`, `api/app/Modules/Escalas/Infrastructure/Database/Migrations/2026_12_08_001900_criar_equipes.php`, `api/app/Modules/Escalas/Presentation/Montagem/rotas-membro-equipes.php`, `api/app/Modules/Escalas/Presentation/Montagem/EquipesController.php`, `api/tests/Feature/Escalas/EquipesTest.php`
- **Status:** Pendente
- **Detalhe:** [tasks/T-19.md](tasks/T-19.md)

## T-20 — Aniversários da equipe, parabéns e repertório
- **Issue:** #134
- **Onda:** W5
- **Depende de:** T-10, T-12
- **Arquivos de saída:** `api/app/Modules/Escalas/Application/Engajamento/Aniversarios/`, `api/app/Modules/Escalas/Application/Engajamento/Repertorio/`, `api/app/Modules/Escalas/Infrastructure/Engajamento/Rotinas/AniversariosDaEquipe.php`, `api/app/Modules/Escalas/Infrastructure/Database/Migrations/2026_12_08_002900_criar_parabens_preferencias_e_repertorios.php`, `api/app/Modules/Escalas/Presentation/Engajamento/rotas-membro-aniversarios-repertorio.php`, `api/app/Modules/Escalas/Presentation/Engajamento/AniversariosRepertorioController.php`, `api/tests/Feature/Escalas/AniversariosTest.php`, `api/tests/Feature/Escalas/RepertorioTest.php`
- **Status:** Pendente
- **Detalhe:** [tasks/T-20.md](tasks/T-20.md)

## T-21 — Painel: agenda, cultos, programação fixa e dias sem culto
- **Issue:** #135
- **Onda:** W5
- **Depende de:** T-08, T-13
- **Arquivos de saída:** `web/src/features/Programacao/`, `web/src/app/painel/roteador.tsx`, `web/src/app/painel/Navegacao.tsx`, `web/src/app/painel/capacidades.ts`
- **Status:** Pendente
- **Detalhe:** [tasks/T-21.md](tasks/T-21.md)

## T-22 — Preenchimento automático e aprendiz
- **Issue:** #136
- **Onda:** W6
- **Depende de:** T-15
- **Arquivos de saída:** `api/app/Modules/Escalas/Domain/Montagem/Sugestao.php`, `api/app/Modules/Escalas/Application/Montagem/Sugerir/`, `api/app/Modules/Escalas/Presentation/Montagem/rotas-membro-sugestao.php`, `api/app/Modules/Escalas/Presentation/Montagem/SugestaoController.php`, `api/tests/Unit/Escalas/SugestaoTest.php`, `api/tests/Feature/Escalas/SugestaoTest.php`
- **Status:** Pendente
- **Detalhe:** [tasks/T-22.md](tasks/T-22.md)

## T-23 — Pesquisa de disponibilidade
- **Issue:** #137
- **Onda:** W6
- **Depende de:** T-15
- **Arquivos de saída:** `api/app/Modules/Escalas/Application/Montagem/Pesquisa/`, `api/app/Modules/Escalas/Infrastructure/Montagem/PesquisasPostgres.php`, `api/app/Modules/Escalas/Infrastructure/Database/Migrations/2026_12_08_002000_criar_pesquisas_disponibilidade.php`, `api/app/Modules/Escalas/Presentation/Montagem/rotas-membro-pesquisa.php`, `api/app/Modules/Escalas/Presentation/Montagem/PesquisaController.php`, `api/tests/Feature/Escalas/PesquisaDisponibilidadeTest.php`
- **Status:** Pendente
- **Detalhe:** [tasks/T-23.md](tasks/T-23.md)

## T-24 — Substituição de quem recusou
- **Issue:** #138
- **Onda:** W6
- **Depende de:** T-15
- **Arquivos de saída:** `api/app/Modules/Escalas/Application/Montagem/Substituicao/`, `api/app/Modules/Escalas/Infrastructure/Database/Migrations/2026_12_08_002100_criar_substituicoes.php`, `api/app/Modules/Escalas/Presentation/Montagem/rotas-membro-substituicao.php`, `api/app/Modules/Escalas/Presentation/Montagem/SubstituicaoController.php`, `api/tests/Feature/Escalas/SubstituicaoTest.php`
- **Status:** Pendente
- **Detalhe:** [tasks/T-24.md](tasks/T-24.md)

## T-25 — Cobrança automática e lembrete de véspera
- **Issue:** #139
- **Onda:** W6
- **Depende de:** T-16
- **Arquivos de saída:** `api/app/Modules/Escalas/Application/Resposta/Cobranca/`, `api/app/Modules/Escalas/Infrastructure/Resposta/Rotinas/CobrarRespostas.php`, `api/app/Modules/Escalas/Infrastructure/Resposta/Rotinas/LembrarVespera.php`, `api/tests/Feature/Escalas/CobrancaTest.php`
- **Status:** Pendente
- **Detalhe:** [tasks/T-25.md](tasks/T-25.md)

## T-26 — Pendências do líder (núcleo e fontes extensíveis)
- **Issue:** #140
- **Onda:** W6
- **Depende de:** T-17, T-18
- **Arquivos de saída:** `api/app/Modules/Escalas/Application/Acompanhamento/Pendencias/`, `api/app/Modules/Escalas/Presentation/Acompanhamento/rotas-membro-pendencias.php`, `api/app/Modules/Escalas/Presentation/Acompanhamento/PendenciasController.php`, `api/tests/Feature/Escalas/PendenciasTest.php`
- **Status:** Pendente
- **Detalhe:** [tasks/T-26.md](tasks/T-26.md)

## T-27 — QR check-in e modo domingo (API)
- **Issue:** #141
- **Onda:** W6
- **Depende de:** T-17
- **Arquivos de saída:** `api/app/Modules/Escalas/Application/Domingo/Checkin/`, `api/app/Modules/Escalas/Application/Domingo/ModoDomingo/`, `api/app/Modules/Escalas/Infrastructure/Database/Migrations/2026_12_08_003000_criar_checkin_igrejas.php`, `api/app/Modules/Escalas/Presentation/Domingo/rotas-membro-domingo.php`, `api/app/Modules/Escalas/Presentation/Domingo/DomingoController.php`, `api/tests/Feature/Escalas/CheckinTest.php`, `api/tests/Feature/Escalas/ModoDomingoTest.php`
- **Status:** Pendente
- **Detalhe:** [tasks/T-27.md](tasks/T-27.md)

## T-28 — Relatórios, CSV, relatório do culto e dashboard (API)
- **Issue:** #142
- **Onda:** W6
- **Depende de:** T-16, T-17
- **Arquivos de saída:** `api/app/Modules/Escalas/Application/Acompanhamento/Relatorios/`, `api/app/Modules/Escalas/Application/Acompanhamento/Dashboard/`, `api/app/Modules/Escalas/Application/Acompanhamento/RelatorioCulto/`, `api/app/Modules/Escalas/Infrastructure/Acompanhamento/ExportarRelatorioCsv.php`, `api/app/Modules/Escalas/Infrastructure/Database/Migrations/2026_12_08_003100_criar_relatorios_culto.php`, `api/app/Modules/Escalas/Presentation/Acompanhamento/rotas-membro-relatorios.php`, `api/app/Modules/Escalas/Presentation/Acompanhamento/rotas-painel-relatorios.php`, `api/app/Modules/Escalas/Presentation/Acompanhamento/RelatoriosController.php`, `api/tests/Feature/Escalas/RelatoriosTest.php`, `api/tests/Feature/Escalas/DashboardTest.php`
- **Status:** Pendente
- **Detalhe:** [tasks/T-28.md](tasks/T-28.md)

## T-29 — Painel: ministérios, cargos, ocupantes e membros
- **Issue:** #143
- **Onda:** W6
- **Depende de:** T-10, T-12, T-21
- **Arquivos de saída:** `web/src/features/Escalas/ui/painel-ministerios/`, `web/src/features/Escalas/api/painel-ministerios.ts`, `web/src/features/Escalas/mocks/painel-ministerios.ts`, `web/src/features/Escalas/__tests__/painel-ministerios.test.tsx`, `web/src/features/Escalas/index.ts`, `web/src/app/painel/roteador.tsx`, `web/src/app/painel/Navegacao.tsx`, `web/src/app/painel/capacidades.ts`
- **Status:** Pendente
- **Detalhe:** [tasks/T-29.md](tasks/T-29.md)

## T-30 — Área do membro: opção "Escala"
- **Issue:** #144
- **Onda:** W6
- **Depende de:** T-11, T-15, T-16
- **Arquivos de saída:** `web/src/features/Escalas/rotas/minhas-escalas.tsx`, `web/src/features/Escalas/ui/minhas-escalas/`, `web/src/features/Escalas/api/minhas-escalas.ts`, `web/src/features/Escalas/mocks/minhas-escalas.ts`, `web/src/features/Escalas/i18n/minhas-escalas.ts`, `web/src/features/Escalas/__tests__/minhas-escalas.test.tsx`
- **Status:** Pendente
- **Detalhe:** [tasks/T-30.md](tasks/T-30.md)

## T-31 — Liderança: montar a escala do culto, conflitos e presença
- **Issue:** #145
- **Onda:** W6
- **Depende de:** T-12, T-14, T-15, T-17
- **Arquivos de saída:** `web/src/features/Escalas/rotas/montar-escala.tsx`, `web/src/features/Escalas/ui/montar-escala/`, `web/src/features/Escalas/api/montar-escala.ts`, `web/src/features/Escalas/mocks/montar-escala.ts`, `web/src/features/Escalas/i18n/montar-escala.ts`, `web/src/features/Escalas/__tests__/montar-escala.test.tsx`
- **Status:** Pendente
- **Detalhe:** [tasks/T-31.md](tasks/T-31.md)

## T-32 — Montar o mês
- **Issue:** #146
- **Onda:** W7
- **Depende de:** T-19, T-22
- **Arquivos de saída:** `api/app/Modules/Escalas/Application/Montagem/Mes/`, `api/app/Modules/Escalas/Presentation/Montagem/rotas-membro-mes.php`, `api/app/Modules/Escalas/Presentation/Montagem/MesController.php`, `api/tests/Feature/Escalas/MontarMesTest.php`
- **Status:** Pendente
- **Detalhe:** [tasks/T-32.md](tasks/T-32.md)

## T-33 — Piloto automático
- **Issue:** #147
- **Onda:** W7
- **Depende de:** T-22, T-23
- **Arquivos de saída:** `api/app/Modules/Escalas/Application/Montagem/Piloto/`, `api/app/Modules/Escalas/Infrastructure/Montagem/Rotinas/Piloto.php`, `api/app/Modules/Escalas/Infrastructure/Database/Migrations/2026_12_08_002500_criar_pilotos.php`, `api/app/Modules/Escalas/Presentation/Montagem/rotas-membro-piloto.php`, `api/app/Modules/Escalas/Presentation/Montagem/PilotoController.php`, `api/tests/Feature/Escalas/PilotoTest.php`
- **Status:** Pendente
- **Detalhe:** [tasks/T-33.md](tasks/T-33.md)

## T-34 — Troca de dia
- **Issue:** #148
- **Onda:** W7
- **Depende de:** T-15, T-16, T-26
- **Arquivos de saída:** `api/app/Modules/Escalas/Application/Resposta/Trocas/`, `api/app/Modules/Escalas/Application/Resposta/Pendencias/FonteTrocas.php`, `api/app/Modules/Escalas/Infrastructure/Resposta/Rotinas/ExpirarTrocas.php`, `api/app/Modules/Escalas/Infrastructure/Database/Migrations/2026_12_08_002600_criar_trocas.php`, `api/app/Modules/Escalas/Presentation/Resposta/rotas-membro-trocas.php`, `api/app/Modules/Escalas/Presentation/Resposta/TrocasController.php`, `api/tests/Feature/Escalas/TrocaTest.php`
- **Status:** Pendente
- **Detalhe:** [tasks/T-34.md](tasks/T-34.md)

## T-35 — Vaga oferecida e escala aberta
- **Issue:** #149
- **Onda:** W7
- **Depende de:** T-16, T-26
- **Arquivos de saída:** `api/app/Modules/Escalas/Application/Resposta/Vagas/`, `api/app/Modules/Escalas/Application/Resposta/EscalaAberta/`, `api/app/Modules/Escalas/Infrastructure/Database/Migrations/2026_12_08_002700_criar_vagas_e_escalas_abertas.php`, `api/app/Modules/Escalas/Presentation/Resposta/rotas-membro-vagas.php`, `api/app/Modules/Escalas/Presentation/Resposta/VagasController.php`, `api/tests/Feature/Escalas/VagaOferecidaTest.php`, `api/tests/Feature/Escalas/EscalaAbertaTest.php`
- **Status:** Pendente
- **Detalhe:** [tasks/T-35.md](tasks/T-35.md)

## T-36 — "Quero servir", avisos do ministério e agradecimento
- **Issue:** #150
- **Onda:** W7
- **Depende de:** T-10, T-26
- **Arquivos de saída:** `api/app/Modules/Escalas/Application/Engajamento/QueroServir/`, `api/app/Modules/Escalas/Application/Engajamento/AvisosMinisterio/`, `api/app/Modules/Escalas/Application/Engajamento/Agradecimento/`, `api/app/Modules/Escalas/Application/Engajamento/Pendencias/FontePedidosServir.php`, `api/app/Modules/Escalas/Application/Engajamento/Pendencias/FonteAgradecimento.php`, `api/app/Modules/Escalas/Infrastructure/Database/Migrations/2026_12_08_002800_criar_pedidos_servir_avisos_e_agradecimentos.php`, `api/app/Modules/Escalas/Presentation/Engajamento/rotas-membro-engajamento.php`, `api/app/Modules/Escalas/Presentation/Engajamento/EngajamentoController.php`, `api/tests/Feature/Escalas/QueroServirTest.php`, `api/tests/Feature/Escalas/AvisosMinisterioTest.php`, `api/tests/Feature/Escalas/AgradecimentoTest.php`
- **Status:** Pendente
- **Detalhe:** [tasks/T-36.md](tasks/T-36.md)

## T-37 — Relatório mensal, resumo semanal e alcance
- **Issue:** #151
- **Onda:** W7
- **Depende de:** T-28
- **Arquivos de saída:** `api/app/Modules/Escalas/Application/Acompanhamento/Mensal/`, `api/app/Modules/Escalas/Application/Acompanhamento/Alcance/`, `api/app/Modules/Escalas/Infrastructure/Acompanhamento/Rotinas/RelatorioMensal.php`, `api/app/Modules/Escalas/Infrastructure/Acompanhamento/Rotinas/ResumoSemanal.php`, `api/app/Modules/Escalas/Presentation/Acompanhamento/rotas-membro-mensal-alcance.php`, `api/app/Modules/Escalas/Presentation/Acompanhamento/MensalAlcanceController.php`, `api/tests/Feature/Escalas/RelatorioMensalTest.php`, `api/tests/Feature/Escalas/AlcanceTest.php`
- **Status:** Pendente
- **Detalhe:** [tasks/T-37.md](tasks/T-37.md)

## T-38 — Pesquisa de clima anônima (API)
- **Issue:** #152
- **Onda:** W7
- **Depende de:** T-10, T-26
- **Arquivos de saída:** `api/app/Modules/Escalas/Domain/Clima/`, `api/app/Modules/Escalas/Application/Clima/`, `api/app/Modules/Escalas/Infrastructure/Clima/Rotinas/CicloDoClima.php`, `api/app/Modules/Escalas/Infrastructure/Clima/ClimaPostgres.php`, `api/app/Modules/Escalas/Infrastructure/Database/Migrations/2026_12_08_003300_criar_clima.php`, `api/app/Modules/Escalas/Presentation/Clima/rotas-membro-clima.php`, `api/app/Modules/Escalas/Presentation/Clima/rotas-painel-clima.php`, `api/app/Modules/Escalas/Presentation/Clima/ClimaController.php`, `api/tests/Feature/Escalas/ClimaTest.php`, `api/tests/Arquitetura/ClimaAnonimoTest.php`
- **Status:** Pendente
- **Detalhe:** [tasks/T-38.md](tasks/T-38.md)

## T-39 — Domingo e relatórios: QR, modo domingo, relatórios, relatório do culto e dashboard
- **Issue:** #153
- **Onda:** W7
- **Depende de:** T-27, T-28, T-29, T-31
- **Arquivos de saída:** `web/src/features/Escalas/rotas/domingo-relatorios.tsx`, `web/src/features/Escalas/ui/domingo-relatorios/`, `web/src/features/Escalas/api/domingo-relatorios.ts`, `web/src/features/Escalas/mocks/domingo-relatorios.ts`, `web/src/features/Escalas/i18n/domingo-relatorios.ts`, `web/src/features/Escalas/__tests__/domingo-relatorios.test.tsx`, `web/src/features/Escalas/ui/painel-relatorios/`, `web/src/features/Escalas/__tests__/painel-relatorios.test.tsx`, `web/src/app/painel/roteador.tsx`, `web/src/app/painel/Navegacao.tsx`, `web/src/app/painel/capacidades.ts`, `web/package.json`, `pnpm-lock.yaml`
- **Status:** Pendente
- **Detalhe:** [tasks/T-39.md](tasks/T-39.md)

## T-40 — Liderança: montar o mês, preencher automaticamente e equipes
- **Issue:** #154
- **Onda:** W8
- **Depende de:** T-19, T-31, T-32
- **Arquivos de saída:** `web/src/features/Escalas/rotas/montar-mes.tsx`, `web/src/features/Escalas/ui/montar-mes/`, `web/src/features/Escalas/api/montar-mes.ts`, `web/src/features/Escalas/mocks/montar-mes.ts`, `web/src/features/Escalas/i18n/montar-mes.ts`, `web/src/features/Escalas/__tests__/montar-mes.test.tsx`
- **Status:** Pendente
- **Detalhe:** [tasks/T-40.md](tasks/T-40.md)

## T-41 — Liderança: pesquisa de disponibilidade, substituição, piloto e pendências
- **Issue:** #155
- **Onda:** W8
- **Depende de:** T-23, T-24, T-26, T-31, T-33
- **Arquivos de saída:** `web/src/features/Escalas/rotas/lideranca-pendencias.tsx`, `web/src/features/Escalas/ui/lideranca-pendencias/`, `web/src/features/Escalas/api/lideranca-pendencias.ts`, `web/src/features/Escalas/mocks/lideranca-pendencias.ts`, `web/src/features/Escalas/i18n/lideranca-pendencias.ts`, `web/src/features/Escalas/__tests__/lideranca-pendencias.test.tsx`
- **Status:** Pendente
- **Detalhe:** [tasks/T-41.md](tasks/T-41.md)

## T-42 — Área do membro: troca, vagas, oportunidades, quero servir, avisos, aniversários e pesquisa
- **Issue:** #156
- **Onda:** W8
- **Depende de:** T-20, T-23, T-30, T-34, T-35, T-36
- **Arquivos de saída:** `web/src/features/Escalas/rotas/engajamento-membro.tsx`, `web/src/features/Escalas/ui/engajamento-membro/`, `web/src/features/Escalas/api/engajamento-membro.ts`, `web/src/features/Escalas/mocks/engajamento-membro.ts`, `web/src/features/Escalas/i18n/engajamento-membro.ts`, `web/src/features/Escalas/__tests__/engajamento-membro.test.tsx`
- **Status:** Pendente
- **Detalhe:** [tasks/T-42.md](tasks/T-42.md)

## T-43 — Liderança: aprovação de troca, escala aberta, pedidos para servir, avisos, agradecimento e repertório
- **Issue:** #157
- **Onda:** W8
- **Depende de:** T-20, T-31, T-34, T-35, T-36
- **Arquivos de saída:** `web/src/features/Escalas/rotas/engajamento-lider.tsx`, `web/src/features/Escalas/ui/engajamento-lider/`, `web/src/features/Escalas/api/engajamento-lider.ts`, `web/src/features/Escalas/mocks/engajamento-lider.ts`, `web/src/features/Escalas/i18n/engajamento-lider.ts`, `web/src/features/Escalas/__tests__/engajamento-lider.test.tsx`
- **Status:** Pendente
- **Detalhe:** [tasks/T-43.md](tasks/T-43.md)

## T-44 — Clima, alcance, relatório mensal, imagem/PDF da escala e mensagem do grupo
- **Issue:** #158
- **Onda:** W8
- **Depende de:** T-30, T-37, T-38, T-39
- **Arquivos de saída:** `web/src/features/Escalas/rotas/clima-alcance.tsx`, `web/src/features/Escalas/ui/clima-alcance/`, `web/src/features/Escalas/api/clima-alcance.ts`, `web/src/features/Escalas/mocks/clima-alcance.ts`, `web/src/features/Escalas/i18n/clima-alcance.ts`, `web/src/features/Escalas/__tests__/clima-alcance.test.tsx`, `web/src/features/Escalas/ui/painel-clima/`, `web/src/features/Escalas/__tests__/painel-clima.test.tsx`, `web/src/app/painel/roteador.tsx`, `web/src/app/painel/Navegacao.tsx`, `web/src/app/painel/capacidades.ts`
- **Status:** Pendente
- **Detalhe:** [tasks/T-44.md](tasks/T-44.md)

## T-45 — Organograma dos ministérios (COULD)
- **Issue:** #159
- **Onda:** W9
- **Depende de:** T-29, T-44
- **Arquivos de saída:** `web/src/features/Escalas/ui/organograma/`, `web/src/features/Escalas/__tests__/organograma.test.tsx`, `web/src/app/painel/roteador.tsx`, `web/src/app/painel/Navegacao.tsx`, `web/src/app/painel/capacidades.ts`
- **Status:** Bloqueada por P2 OPEN-005 (visibilidade dos participantes)
- **Detalhe:** [tasks/T-45.md](tasks/T-45.md)

## T-46 — Jornadas críticas das escalas no Playwright
- **Issue:** #160
- **Onda:** W9
- **Depende de:** T-40, T-41, T-42, T-43, T-44
- **Arquivos de saída:** `web/e2e/escalas/`
- **Status:** Pendente
- **Detalhe:** [tasks/T-46.md](tasks/T-46.md)

## Notas de execução

- `python3 <governança>/scripts/issue.py check-tasks docs/spec/0006-escalas-de-voluntarios/tasks.md` antes de liberar.
- Modo per-spec: uma sessão por onda; testes de cada task escritos e confirmados como falhos (Red) antes do código; no checkpoint da onda: suíte, `composer gate`, `pnpm --filter web gate`, contrato regerado, `docs/modules/` atualizados (skill `docs-modulo`) e review consolidado (`docs/agents/software-engineer/references/execution-modes.md`).
- Itens ❓ citados numa task são perguntados ao usuário antes do Red dessa task.
- T-45 está bloqueada até P2 OPEN-005 ser decidida; não bloqueia as demais.
- Decisão arquitetural não prevista: PARAR e acionar `adr-arquitetura`.
- Legado do Escala (`C:\Users\bmspr\Downloads\escala-voluntarios\escala-voluntarios`): somente leitura.
