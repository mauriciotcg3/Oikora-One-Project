# OIK-PLAN-0006: Escalas de voluntários

**Spec relacionada:** OIK-SPEC-0006 (`spec.md`, aprovada em 2026-12-07)
**Status:** Aprovado em 2026-12-07
**Data:** 2026-12-07

Convenções: caminhos relativos à raiz do `Oikora-One-Project`. `RN-NN` = regra da `spec.md`; `ADR-00NN §i` = OIK-ADR-00NN, item *i* da Decisão; `P2` = `docs/product/0002-escalas-de-voluntarios.md`.

## 1. Módulos e fronteiras

| Módulo | Pasta | Responsabilidade | Fonte |
|---|---|---|---|
| Programação (novo) | `api/app/Modules/Programacao/` | Cultos, programação fixa, dias sem culto, feriados; Contract `Cultos`; eventos `CultoCancelado`, `CultoAlterado` | ADR-0018 §1 |
| Escalas (novo) | `api/app/Modules/Escalas/` | Ministérios, cargos, liderança, delegação, funções, membros, escalas, respostas, trocas, pesquisas, relatórios; Contract `LiderancaDeMinisterio` | ADR-0017 §1–§2; ADR-0018 §2 |
| Identidade (existente) | `api/app/Modules/Identidade/` | Grupo de rotas `membro`, ator membro, pedido de vínculo | ADR-0003 §6; ADR-0019 §1–§2 |
| Pessoas (existente) | `api/app/Modules/Pessoas/` | Publica eventos `PessoaSaiuDaIgreja` (inativação, transferência aprovada, lixeira) | RN-25; COMM-002 |
| Autorização, Avisos (existentes) | — | Permissões novas; tipos de aviso novos | ADR-0017 §4; ADR-0019 §4 |

Dependências permitidas (ADR-0018 §3): `Escalas` → `Programacao`, `Pessoas`, `Organizacao`, `Avisos`, `Auditoria`, `Autorizacao` (só Contracts — MOD-002, DB-001). `Programacao` → `Organizacao`, `Avisos`, `Auditoria`, `Autorizacao`. Ninguém depende de `Escalas`, exceto a Identidade lendo `LiderancaDeMinisterio` para o `/me` (Contract).

**Organização interna de `Escalas`** (decisão local, MOD-004): subpastas por assunto em `Application/`, `Domain/`, `Infrastructure/` e `Presentation/` — `Estrutura` (ministérios, cargos, delegação, membros, funções), `Montagem` (escala, conflitos, sugestão, mês, equipes, pesquisa, substituição, piloto), `Resposta` (opção "Escala", indisponibilidade, troca, vagas, escala aberta), `Engajamento` (quero servir, avisos do ministério, agradecimento, aniversários, repertório), `Domingo` (presença, check-in, modo domingo), `Acompanhamento` (pendências, dashboard, relatórios, alcance, resumo), `Clima`. O `EscalasServiceProvider` (e o `ProgramacaoServiceProvider`, igual) carrega por varredura `Presentation/{,*/}rotas-membro*.php` e `Presentation/{,*/}rotas-painel*.php` (um arquivo de rotas por task), os ouvintes em `Application/*/Reacoes/*.php` e as rotinas em `Infrastructure/{,*/}Rotinas/*.php`; as Pendências descobrem as fontes em `Application/*/Pendencias/Fonte*.php`. Assim, tasks de assuntos diferentes não editam o mesmo arquivo (T-04). No front, `features/Escalas/rotas.ts` coleta `rotas/*.tsx` por `import.meta.glob` (T-11).

**Frontend** (ADR-0006, ADR-0019 §3): `web/src/features/Programacao/` e `web/src/features/Escalas/` (segmentos `api/`, `ui/`, `model/`; Public API em `index.ts` — FE-MOD-003). Telas da secretaria na entrada `painel`; opção "Escala" e "Liderança" na entrada `membro`.

## 2. Modelo de dados

Todas as tabelas: `organizacao_id` + RLS por organização (ADR-0002), UUID público, `created_at`/`updated_at`, FKs compostas com `organizacao_id` como na OIK-SPEC-0001. Migrations em `Infrastructure/Database/Migrations/` de cada módulo.

**Programação**

| Tabela | Campos principais | Regras |
|---|---|---|
| `cultos` | igreja, titulo, tipo (`culto`, `reuniao`, `evento`, `especial`), data, inicio, fim (nulo = início + 2h no cálculo de conflito), recado, `programacao_id`, cancelado_em | Recusa data bloqueada (RN-16); fonte P2 FR-013 |
| `programacoes_fixas` | igreja, titulo, tipo, dia_semana, inicio, fim, recorrencia (`semanal` ou semanas do mês 1–5/última), ativa, dia_geracao (padrão 1) | RN-17 |
| `dias_bloqueados` | igreja (nulo = todas), inicio, fim (≤ 62 dias), motivo | RN-16 |
| `programacao_geracoes` | igreja, mês, executada_em | Idempotência da geração mensal |

Feriados nacionais: cálculo em `Domain/Feriados` (fixos + móveis a partir da Páscoa), sem tabela (ADR-0018 §1).

**Escalas — estrutura**

| Tabela | Campos principais | Regras |
|---|---|---|
| `ministerios` | igreja, nome (único por igreja, sem diferenciar maiúsculas), descricao, cor, `ministerio_pai_id`, troca_aprovacao, usa_repertorio, ativo | RN-02, RN-15, RN-24, RN-26; check: pai sem pai (um nível) |
| `cargos_ministerio` | ministerio, nome, lideranca | ADR-0017 §1 |
| `ocupacoes_cargo` | cargo, pessoa, desde, ate | Um ocupante vigente por cargo (único parcial `ate is null`); RN-04 |
| `delegacoes_escala` | ministerio, pessoa, concedida_por (pessoa), concedida_em, retirada_em | Única vigente por ministério × pessoa; RN-05 |
| `membros_ministerio` | ministerio, pessoa, desde, ate | RN-08, RN-25 |
| `funcoes_ministerio` | ministerio, nome, descricao, qtd_padrao, ordem, icone, roteiro, chegada_min, ativa | RN-15 |
| `habilidades` | membro_ministerio, funcao, nivel (`apta`, `aprendiz`), promocao_adiada_ate | RN-11, RN-21 |
| `regras_servico` | pessoa, dias_semana[], periodos[], max_mes, um_por_dia, par_pessoa_id | P2 FR-012 (vale em todas as igrejas — RN-09) |

**Escalas — montagem e resposta**

| Tabela | Campos principais | Regras |
|---|---|---|
| `escalas` | culto, ministerio, estado (`rascunho`, `publicada`, `cancelada`), publicada_em, versao | Única por culto × ministério; RN-10, RN-26 |
| `itens_escala` | escala, funcao, pessoa, aprendiz, resposta (`pendente`, `confirmado`, `recusado`, `substituicao`), respondido_em, observacao, presenca (`presente`, `falta`), presenca_em, presenca_por, cobrado_em, alerta_lider_em, origem (`manual`, `sugestao`, `equipe`, `troca`, `vaga`, `escala_aberta`) | RN-10, RN-13, RN-18 |
| `alteracoes_escala` | escala, saiu (pessoa, função), entrou (pessoa, função), autor, em | Mudança em publicada (P2 FR-024) |
| `indisponibilidades` | pessoa, inicio, fim, motivo, origem (`periodo`, `pesquisa`), culto (origem pesquisa) | RN-09, RN-11 |
| `equipes` / `membros_equipe` | ministerio, nome / equipe, funcao, pessoa | P2 FR-033 |
| `pesquisas_disponibilidade` | ministerio, mes, prazo, aberta_por, recado | RN-22 |
| `respostas_disponibilidade` | pesquisa, pessoa, respondida_em, recado | Cultos marcados vão para `indisponibilidades` (origem `pesquisa`) |
| `substituicoes` | item, pessoa_original, pessoa_substituta, estado, motivo, decidido_por | P2 FR-035 |
| `pilotos` | ministerio, ativo, dia_pesquisa (padrão 15), dia_rascunho (padrão 20), ultima_pesquisa_mes, ultimo_rascunho_mes | RN-12 |
| `trocas` | grupo, item_origem, item_destino, solicitante, alvo, estado (`proposta`, `aguardando_lider`, `concluida`, `recusada`, `cancelada`, `expirada`, `reprovada`), mensagem, decidido_por | RN-14 |
| `vagas_oferecidas` | item, oferecida_por, aceita_por, estado | P2 FR-042 |
| `escalas_abertas` / `inscricoes_escala_aberta` | culto, ministerio, funcao, quantidade, abrangencia (`ministerio`, `igreja`), prazo, descricao, aberta / chamada, pessoa | RN-22 |

**Escalas — engajamento, domingo, acompanhamento, clima**

| Tabela | Campos principais |
|---|---|
| `pedidos_servir` | ministerio, pessoa, mensagem, estado, decidido_por |
| `avisos_ministerio` | ministerio, titulo, texto, expira_em, autor |
| `agradecimentos` | pessoa, ministerio, mes, mensagem, autor |
| `parabens` | para_pessoa, de_pessoa, mensagem |
| `preferencias_equipe` | pessoa, mostrar_aniversario (padrão verdadeiro) |
| `repertorios` | culto, ministerio, ordem, musica, tom, link, observacao |
| `relatorios_culto` | culto, ministerio, marcadores[], texto, autor |
| `checkin_igrejas` | igreja, token (aleatório, rotacionável) |
| `clima_pesquisas`, `clima_respostas`, `clima_participacoes`, `clima_conversas` | ADR-0020 §1–§3 |

Contatos, aniversário, foto, menor/responsável e consentimento vêm da ficha da Pessoa pelos Contracts de Pessoas (`ContatosDaPessoa` e um Contract novo `ExibicaoDaPessoa` — T-10); Escalas não copia esses dados (RN-01).

## 3. Contratos de API

Formato e erros como na OIK-SPEC-0001: JSON, 422 por campo com `codigo`, 403 com motivo codificado, 409 por `versao`, paginação `pagina`/`por_pagina`, `meta.acoes`. Contrato OpenAPI pelo Scramble e `packages/api-contrato` regerados **no checkpoint de cada onda** (não por task), conforme `project.md` "Contrato depois de mudar rota".

**Área do membro** (`/api/v1/membro/*`, middleware `membro`: sessão, organização ativa, ator = Pessoa do acesso; sem elevação — ADR-0019 §2)

- Conta e vínculo: `GET /api/v1/igrejas/busca` (público mínimo), `POST /api/v1/conta/pedidos-vinculo`, `GET /api/v1/conta/pedidos-vinculo` (conta sem acesso — ADR-0003 §12).
- `/me` ganha `lideranca: { ministerios_liderados: [uuid], ministerios_que_monta: [uuid] }` (ADR-0019 §3).
- Opção "Escala": `GET /membro/escalas` (minhas próximas e histórico), `GET /membro/ministerios/{id}/escalas?mes=`, `POST /membro/itens/{id}/resposta`, `GET|POST|DELETE /membro/indisponibilidades`, pesquisa `GET|PUT /membro/pesquisas/{id}/resposta`, trocas `GET|POST /membro/trocas`, `POST /membro/trocas/{id}/aceitar|recusar|cancelar`, vagas `GET /membro/vagas`, `POST /membro/vagas/{id}/aceitar`, escala aberta `GET /membro/oportunidades`, `POST /membro/escalas-abertas/{id}/inscricao`, `POST /membro/pedidos-servir`, `GET /membro/avisos-ministerio`, aniversários `GET /membro/aniversariantes`, `POST /membro/parabens`, `PUT /membro/preferencias-equipe`, check-in `POST /membro/checkin/{token}`, clima `GET|POST /membro/clima/{id}`.
- Liderança (`/membro/lideranca/ministerios/{id}/…`, autorização pelo `LiderancaDeMinisterio` — ADR-0017 §2–§3): membros, habilidades, regras, delegações, funções, equipes, escalas (`GET` mês; `PUT /escalas/{culto}` salvar; `POST …/publicar|rascunho|copiar-anterior`; `POST …/sugestao`), mês (`GET|PUT /mes/{aaaa-mm}`, `POST /mes/{aaaa-mm}/publicar`), conflitos (`GET /escalas/{culto}/candidatos`), pesquisa, substitutos, piloto, presença, modo domingo, pendências, avisos, agradecimentos, repertório, escala aberta, aprovação de troca, relatórios, clima (agregado).

**Painel da secretaria** (`/api/v1/painel/*`, middleware `painel` existente; permissões do catálogo — ADR-0017 §4)

- `GET|POST /painel/ministerios`, `PUT|DELETE /painel/ministerios/{id}` (exclusão com `confirmacao_nome` quando há escalas — RN-15), cargos `GET|POST /painel/ministerios/{id}/cargos`, `PUT|DELETE /painel/cargos/{id}`, ocupante `PUT /painel/cargos/{id}/ocupante`, membros `GET|POST|DELETE /painel/ministerios/{id}/membros`.
- Programação: `GET|POST /painel/cultos`, `PUT|DELETE /painel/cultos/{id}`, `GET /painel/agenda?mes=&igreja=`, `GET|POST|PUT /painel/programacoes-fixas`, `GET /painel/programacoes-fixas/previa?mes=`, `POST /painel/programacoes-fixas/gerar`, `GET|POST|DELETE /painel/dias-bloqueados`.
- Vínculos: `GET /painel/pedidos-vinculo`, `POST /painel/pedidos-vinculo/{id}/ligar|criar|recusar`.
- Relatórios e mensal da igreja: `GET /painel/escalas/relatorios/*`, `GET /painel/escalas/dashboard`.

**Permissões novas** (`Autorizacao\Domain\Permissao`, escopo igreja salvo indicação): `vinculos.decidir`, `ministerios.gerir`, `ministerios.membros.gerir`, `programacao.gerir`, `programacao.bloqueios.todas` (escopo organização), `escalas.gerir` (montar qualquer escala da igreja), `escalas.relatorios.ver`, `escalas.clima.ver`. Papéis prontos: Administrador recebe todas; Secretaria recebe todas menos `programacao.bloqueios.todas` (P2 §13). Nenhuma é solicitável por concessão temporária exceto `escalas.relatorios.ver` (OIK-ADR-0012 — ❓ confirmar na T-02).

**Tipos de aviso novos** (`Avisos\Domain\TipoAviso`, categoria serviço): `servico.vinculo_decidido`, `servico.escala_publicada`, `servico.escala_lembrete`, `servico.escala_cobranca`, `servico.escala_recusa_lider`, `servico.escala_sem_resposta_lider`, `servico.escala_cancelada`, `servico.vaga_aberta`, `servico.pesquisa_disponibilidade`, `servico.troca_proposta|aceita|expirada|aprovacao`, `servico.cargo_atribuido|retirado`, `servico.delegacao_concedida|retirada`, `servico.pedido_servir|decidido`, `servico.aviso_ministerio`, `servico.agradecimento`, `servico.aniversario_equipe`, `servico.parabens`, `servico.piloto`, `servico.resumo_semanal`, `servico.relatorio_mensal`, `servico.clima_aberta|lembrete`, `servico.pessoa_saiu_escala`. Textos montados na leitura, sem dado pessoal no banco (padrão da T-20 da OIK-SPEC-0001).

## 4. Algoritmos

- **Conflitos** (`Escalas\Domain\Montagem\Conflitos`, puro): entrada = culto, candidatos, itens do mês das mesmas Pessoas em todas as igrejas (leitura em lote), indisponibilidades, regras; saída por Pessoa: `indisponivel`, `ocupado[]`, `vezes_mes`, `mesmo_dia`, `regras[]`, `deslocamento[]` (< 90 min entre igrejas). Fim nulo = início + 2h ❓ (o Escala usa uma "hora fim efetiva" — confirmar o padrão na T-15). Fonte: RN-09; P2 FR-017; comportamento do Escala (`includes/escalas_lib.php`, somente leitura).
- **Sugestão** (`Domain/Montagem/Sugestao`, puro, determinístico com desempate por nome): RN-11; aprendiz só como extra quando há apto na mesma função; regra "prefere servir junto" só ordena, não obriga. Nunca grava (endpoint devolve proposta).
- **Liderança** (`LiderancaDeMinisterio`): uma consulta por requisição com ocupações vigentes de cargos com liderança, delegações vigentes e membros, expandindo pai → filhos (ADR-0017 §2); memoizada no ciclo da requisição.
- **Para procurar / promoção**: RN-21, calculados na leitura das pendências.

## 5. Rotinas agendadas

Registradas pelo provider (§1), distribuídas por organização com contexto de RLS e no fuso da organização (ADR-0018 §5; RN-23), como `pessoas:purgar-lixeira`. Novas entradas em `api/routes/console.php` limitadas a dois comandos agregadores: `programacao:rotinas` (diário 05:00) e `escalas:rotinas` (a cada 15 min, cada rotina decide se é hora no fuso da organização e é idempotente por mês/dia).

| Rotina | Quando (fuso da organização) | Task |
|---|---|---|
| Gerar cultos do mês seguinte | dia de geração, 05:00 | T-08 |
| Lembrete de véspera; cobrança 3 dias antes; líder sem resposta na véspera após 12h | a cada 15 min | T-25 |
| Piloto: abrir pesquisa; gerar rascunho | dia configurado | T-33 |
| Expirar trocas | a cada 15 min | T-34 |
| Relatório mensal (dia 1º); resumo semanal (segunda de manhã) | dia 1º / segunda 07:00 | T-37 |
| Agradecimento do mês anterior: pendência calculada do dia 1º ao 7 (sem rotina) | na leitura | T-36 |
| Clima: abrir em mar/jun/set/dez, lembrete 3 dias antes, encerrar em 14 dias | diário | T-38 |
| Aniversário da equipe | diário 08:00 (janela de envio do ADR-0008) | T-20 |

## 6. Bibliotecas e frameworks selecionados

| Escolha | Motivo | ADR relacionado |
|---|---|---|
| Nenhuma biblioteca nova na API | Laravel, Eloquent, filas e agendador existentes cobrem o módulo | ADR-0001, ADR-0008 |
| Exportação CSV de relatórios pelo mesmo mecanismo da exportação de Pessoas (job `pesadas`, OpenSpout) | Reuso | ADR-0008; OIK-SPEC-0001 T-31 |
| Imagem da escala do mês desenhada em `<canvas>` nativo; PDF (escala do mês, relatório mensal) por folha de impressão A4 (`@media print`) | Sem dependência nova no bundle da entrada `membro` (FE-PERF-001) | Decisão local desta feature, sem impacto arquitetural amplo |
| QR Code do check-in gerado no navegador | ❓ EM ABERTO — exige biblioteca pequena de QR ou geração na API; decidir na T-39 (se for dependência nova, registrar no `plan.md` §6) | — |
| Gráficos do dashboard com os componentes já usados no painel (MUI X) | Sem biblioteca nova; ❓ se MUI X Charts não estiver instalado, a T-39 propõe e o usuário aprova | ADR-0006 |

## 7. Estratégia de migração

Não há migração de dados (U-03). Migrations só criam tabelas novas (inclusive `pedidos_vinculo` na Identidade, já prevista no ADR-0003 §2) e não alteram colunas de tabelas existentes, com uma exceção: `igrejas` ganha `cidade`, opcional, para a busca do pedido de vínculo separar igrejas de mesmo nome (T-05; aprovada pelo usuário em 15/12/2026). Rollback: as migrations novas têm `down`; desligar as rotas por feature flag não é necessário porque nada existente muda de comportamento.

## 8. Avaliação nos 5 pilares do projeto

| Pilar | Como este plano atende |
|---|---|
| Desempenho | Conflitos e sugestão calculados com leitura em lote por mês (uma consulta por tipo de dado), atendendo P2 NFR-002; agenda e "Escala" paginadas por mês; modo domingo por consulta curta a cada 30 s (P2 NFR-003); entrada `membro` com orçamento de tamanho no `size-limit`. |
| Simplicidade de manutenção | Dois módulos (ADR-0018); algoritmos em Domain puro testável sem banco; rotas e rotinas por subpasta evitam arquivos disputados; reuso de avisos, exportação e auditoria existentes. |
| Boas práticas | RLS em todas as tabelas; liderança fail-closed (ADR-0017); servidor como autoridade, front só lê `meta.acoes` e `/me`; nada sem login (U-02); clima anônimo por construção (ADR-0020); TDD por task. |
| Escalabilidade | Tudo por organização e igreja; rotinas idempotentes distribuídas por organização; Programação reutilizável por Eventos e Kids; o app consome as mesmas rotas `/membro/*`. |
| Observabilidade / logs | Eventos `programacao.*` e `escalas.*` (ADR-0017/0018/0019/0020), negações de liderança com motivo, rotinas com início, fim e contagens; avisos rastreados em `envios`. |

## 9. Restrições de ADRs aplicadas

- ADR-0002: toda tabela nova com `organizacao_id`, RLS e teste em `api/tests/Rls/`.
- ADR-0003 §6, §12: conta sem acesso só chega à conta e ao pedido de vínculo; organização derivada da igreja escolhida.
- ADR-0004 / 0017 §4: secretaria pelo catálogo; nenhuma rota do líder usa permissões do catálogo.
- ADR-0005: auditoria de cargos, delegações, escalas publicadas e decisões de vínculo; exceção do clima (ADR-0020 §4).
- ADR-0006 / 0019: entrada `membro` sem PWA; rotas do líder fora do grupo `painel`.
- ADR-0008: tipos de aviso na caixa de saída; janela diurna; agendador.
- ADR-0014: telas no UI Standard (estados, ajuda contextual, formulários).
- ADR-0018: fronteira `Escalas` → `Programacao` só por Contract e eventos.

## 10. Riscos e pontos em aberto

- ❓ Fim nulo do culto no cálculo de conflito (T-15).
- ❓ Biblioteca de QR e de gráficos (T-39).
- ❓ `escalas.relatorios.ver` solicitável por concessão temporária (T-02).
- ❓ Inscrito de fora do ministério na escala aberta vira membro? (T-35). Orçamento de tamanho da entrada `membro` (T-11).
- ❓ P2 OPEN-003 (cor por igreja), P2 OPEN-005 (organograma — T-45 bloqueada), retenção do clima (T-38).
- Risco: custo de WhatsApp com lembretes e cobranças sem push (ADR-0019 "Consequências"); mitigação: os avisos respeitam o limite mensal da T-20 da OIK-SPEC-0001 e caem para e-mail.
- Risco: entrada `membro` nova num ponto quente (`web/vite.config.ts`, `web/.size-limit.json`, `compose.yaml`), isolada na T-11; `web/package.json` e `pnpm-lock.yaml` só mudam na T-39.
