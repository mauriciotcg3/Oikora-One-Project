# OIK-SPEC-0006: Escalas de voluntários

**Status:** Aprovada (usuário, 2026-12-07)
**Data:** 2026-12-07
**Fontes usadas:** `docs/product/0002-escalas-de-voluntarios.md` (citado como **P2**, com o ID do item: `P2 FR-004`, `P2 §7`); `docs/product/0001-fundacao-e-pessoas.md` (citado como **P1**); OIK-ADR-0003, 0004, 0005, 0006, 0007, 0008, 0014, 0017, 0018, 0019, 0020 (citados como `ADR-00NN §i` = OIK-ADR-00NN, item *i* da Decisão); respostas do usuário nesta conversa (`U-NN`, abaixo).

### Respostas do usuário (2026-12-07)

| ID | Resposta |
|---|---|
| U-01 | Entram nesta leva **todos** os grupos do Escala: A (núcleo), B (montagem assistida), C (engajamento) e D (domingo e acompanhamento). |
| U-02 | O membro vê e responde às escalas **somente logado**; nenhum link sem senha. |
| U-03 | **Sem migração** do Escala: o Oikora começa do zero; os membros que servem criam conta no Oikora vinculada à sua igreja e acessam a escala dos ministérios de que fazem parte. |
| U-04 | Integração com Google Agenda e Agenda do iPhone **fica para depois**. |
| U-05 | A secretaria cria o ministério e os cargos de liderança (opção "liderança"), atribui o cargo a um membro e pode trocar o líder. O líder é um membro que também serve, inclusive em outros ministérios, e monta a escala no painel do líder; os membros veem a escala na opção "Escala". |
| U-06 | O líder pode dar a membros do ministério a opção "criar escala" (delegação); líder e delegado montam a escala. |
| U-07 | Um ministério pode ser formado por outros (ex.: Mídia = Projeção + Iluminação + Audiovisual, cada um com seu líder); os líderes dos sub-ministérios são responsáveis pelas escalas deles. |
| U-08 | Organograma da igreja (quem lidera e quem participa de cada ministério) é desejável, "como pensamento" — COULD. |
| U-09 | ADRs confirmados: liderança pelo cargo (ADR-0017), módulos Programação + Escalas (ADR-0018), área do membro web sem Web Push (ADR-0019), clima com resposta e participação separadas (ADR-0020). |
| U-10 | As suposições P2 ASSUMPTION-004 a 008 (ministério por igreja; hierarquia de um nível; delegado só monta; delegações sobrevivem à troca de líder; mais de um cargo com liderança) foram apresentadas e o usuário seguiu para a Spec sem objeção. |
| U-11 | Esta Spec é a **OIK-SPEC-0006** (0002–0004 seguem reservadas, U-01 da OIK-SPEC-0001; 0005 já é a padronização completa do frontend, issues #89–#101) e entrega a **base da área do membro** (entrada web `membro`, conta e pedido de vínculo à igreja); a futura OIK-SPEC-0002 constrói sobre ela. |
| U-12 | Excluir ou desativar ministério pai com sub-ministérios é **bloqueado** até desligar ou mover os sub-ministérios. |
| U-13 | Pessoa inativada, transferida de igreja ou enviada à lixeira **sai** dos ministérios e cargos daquela igreja e dos itens de escalas futuras; cada vaga aberta vira pendência e o líder é avisado; o histórico fica. |
| U-14 | Desativar ministério com escalas futuras publicadas **cancela** essas escalas e avisa os escalados; as passadas ficam no histórico. |

## Objetivo

Levar para o Oikora a escala de voluntários das igrejas, hoje num sistema separado (P2 §1–§2): a secretaria estrutura ministérios, sub-ministérios e cargos de liderança; o líder — membro que também serve — e quem ele delegar montam a escala com avisos de conflito e sugestão automática; o membro vê e responde às escalas dos seus ministérios pela própria conta; a liderança acompanha presença e saúde das equipes (P2 §3; U-05).

## Escopo (o que será construído)

**Base da área do membro (U-11; ADR-0019 §1)**
- Entrada web `membro` (celular primeiro), login e criação de conta, auto-cadastro com pedido de vínculo à igreja e a decisão da secretaria no painel (ligar à Pessoa existente, criar ou recusar) — fonte: ADR-0003 §4, §6; P1 FR-018/019; U-03.
- Grupo de rotas `/api/v1/membro/*` com ator "membro" e `/me` ampliado com as capacidades de liderança — fonte: ADR-0019 §2–§3.

**Liderança e estrutura (P2 §9 "Liderança"; ADR-0017)**
- Ministérios por igreja, com ministério pai opcional (um nível) — P2 FR-001–003; U-07; U-10.
- Cargos com ou sem liderança, ocupação e troca de ocupante com histórico — P2 FR-004–005; U-05.
- Delegação "criar escala" — P2 FR-006; U-06.
- Opção "Escala" do membro e acesso ao painel do líder — P2 FR-007; ADR-0019 §3.
- Organograma (COULD) — P2 FR-008; U-08.

**A — Núcleo (P2 §9 A)**
- Funções do ministério; membros do ministério e funções que sabem (apto/aprendiz); regras de serviço — P2 FR-010–012.
- Módulo Programação: cultos, programação fixa, dias sem culto, feriados, agenda — P2 FR-013–016; ADR-0018 §1.
- Escala por culto × ministério com avisos de conflito, rascunho/publicação, escala consolidada do pai — P2 FR-017–019, FR-023–024.
- Resposta do voluntário, indisponibilidade, presença — P2 FR-020–022.

**B — Montagem assistida (P2 §9 B)**
- Preenchimento automático e aprendiz; montar o mês; equipes fixas; pesquisa de disponibilidade; substituição; piloto automático; cobrança automática — P2 FR-030–037.

**C — Engajamento (P2 §9 C)**
- Troca de dia, vaga oferecida, escala aberta, "Quero servir", avisos do ministério, agradecimento, aniversários da equipe, repertório — P2 FR-040–048.

**D — Domingo e acompanhamento (P2 §9 D)**
- QR check-in, modo domingo, pendências, dashboard, relatórios, relatório do culto, relatório mensal, alcance, resumo semanal, pesquisa de clima, imagem/PDF da escala e mensagem do grupo — P2 FR-050–061; ADR-0020.

**Transversal**
- Tipos de aviso do módulo na caixa de saída do Oikora — P2 §15; ADR-0019 §4; ADR-0008.
- Permissões novas da secretaria no catálogo — ADR-0017 §4.
- Auditoria de cargos, delegações e escalas publicadas — ADR-0017 §6; P2 FR-024, NFR-005.

## Non-goals (o que fica de fora, explicitamente)

- Migração de dados do Escala — U-03.
- Links sem senha (link pessoal do mês, link do grupo, link de disponibilidade, `servir.php`, "Quero servir" anônimo) — U-02; P2 §7.
- Integração com Google Agenda e Agenda do iPhone (assinatura `.ics`) — U-04.
- Web Push e PWA/offline — ADR-0019 §4; ADR-0006.
- Telas do app nas lojas — ADR-0019 (o app consome as mesmas rotas depois; OIK-SPEC-0003).
- Ficha do membro, campos configuráveis, formulários públicos e LGPD da área do membro — OIK-SPEC-0002 (U-11).
- Tudo o que o Oikora já tem: login/senha/2FA, usuários e papéis, igrejas, ficha da Pessoa, consentimento, auditoria, backup, saúde do sistema, ajuda e tour — P2 §7.
- Eventos com inscrição, ingresso e check-in de evento — ADR-0018 "Lacunas".

## Regras de negócio

| Regra | Descrição | Fonte |
|---|---|---|
| RN-01 | O voluntário é uma Pessoa do Oikora; não há cadastro paralelo. | P2 BR-001 |
| RN-02 | Ministério pertence a uma igreja; nome único na igreja. Ministério pai é opcional e de um nível: um sub-ministério não tem sub-ministérios. | P2 FR-001, FR-003; U-07; U-10 |
| RN-03 | Cargo com a opção "liderança" dá ao ocupante as capacidades de líder do ministério do cargo e dos seus sub-ministérios; cargo sem liderança só identifica. Mais de um cargo com liderança por ministério é permitido. | P2 FR-004, BR-016, BR-018; ADR-0017 §1–§2; U-10 |
| RN-04 | Só Pessoa com acesso ativo na organização (conta vinculada) ocupa cargo. Trocar o ocupante encerra a ocupação anterior na hora; o anterior continua membro. | P2 FR-005, BR-019, BR-021; ADR-0017 §5 |
| RN-05 | Só líder vigente concede ou retira "criar escala", e só a membro do ministério (ou do pai). A delegação permanece após troca de líder até ser retirada. | P2 FR-006, BR-021; ADR-0017 §5; U-10 |
| RN-06 | O delegado monta, preenche automaticamente, publica, abre pesquisa de disponibilidade, escolhe substituto, marca presença e vê pendências da escala; não mexe em cargos, delegações, funções, membros, avisos, piloto nem relatórios. | P2 BR-020; U-10 |
| RN-07 | Liderança não é papel do painel: rotas do líder ficam na área do membro e não exigem elevação. A secretaria usa o painel com permissões do catálogo. | ADR-0017 §3–§4; ADR-0019 §2 |
| RN-08 | O membro vê só escalas publicadas dos ministérios de que faz parte (membro do sub-ministério vê também a consolidada do pai). | P2 BR-003, BR-010; P2 ASSUMPTION-009 |
| RN-09 | Avisos de conflito (indisponível, horário sobreposto, repetido, vezes no mês, regra pessoal, deslocamento < 1h30 entre igrejas) nunca bloqueiam a publicação. Conflitos contam todos os ministérios e igrejas da Pessoa. | P2 FR-017, BR-002, BR-008 |
| RN-10 | Voltar para rascunho esconde a escala; quem continua na mesma função mantém a confirmação. | P2 FR-018 |
| RN-11 | Preenchimento automático: só aptos, sem indisponibilidade, sem "não posso" na pesquisa, sem horário sobreposto, sem quebrar regra pessoal; prioriza quem serviu menos no mês e está há mais tempo sem servir; aprendiz só como extra junto de apto; nunca grava nem publica. | P2 FR-030–031, BR-004–005 |
| RN-12 | Piloto: no dia da pesquisa abre a pesquisa de disponibilidade; no dia do rascunho gera rascunho; nunca publica. | P2 FR-036, BR-005 |
| RN-13 | Presença só a partir do dia do culto e só em escala publicada. | P2 FR-022, BR-006 |
| RN-14 | Troca: até 2 dias antes do culto; vale o primeiro aceite; mesmo ministério; cada um sabe a função do outro; sem indisponibilidade, conflito ou regra pessoal; livre ou com aprovação do líder, por ministério; sem resposta, expira e avisa quem pediu. | P2 FR-040–041, BR-007 |
| RN-15 | Função usada em escala não é excluída, só desativada; ministério com escalas só é excluído digitando o nome. | P2 FR-002, FR-010, BR-011 |
| RN-16 | Dia sem culto: até 62 dias; recusa culto novo; programação fixa pula; se houver culto, confirmação cancela, apaga as escalas e avisa escalados e líderes; desbloquear não recria. Todas as igrejas só pelo administrador da denominação. | P2 FR-015, BR-012 |
| RN-17 | Programação fixa gera os cultos do mês seguinte no dia configurado (padrão 1), sem duplicar culto existente. | P2 FR-014 |
| RN-18 | Cobrança: lembrete a quem não confirmou até 3 dias antes; na véspera, após 12h, o líder recebe quem continua sem responder. | P2 FR-037 |
| RN-19 | Clima: resposta sem Pessoa, hora ou IP, fora da auditoria; uma por membro e ministério; resultado só com 5+ respostas; comentários embaralhados; "Quero conversar" vai identificado às pendências. | P2 FR-059, BR-013; ADR-0020 |
| RN-20 | Aniversário não aparece à equipe se a Pessoa optou por não mostrar ou, menor, sem autorização do responsável. | P2 FR-047, BR-014 |
| RN-21 | Para procurar: 60+ dias sem servir ou 2 faltas nas últimas 3 escalas. Promoção de aprendiz: 4 serviços como aprendiz com presença; "Ainda não" adia 30 dias. | P2 FR-052, BR-015 |
| RN-22 | Pesquisa de disponibilidade e escala aberta respeitam o prazo; depois dele não aceitam resposta. | P2 FR-034, FR-043 |
| RN-23 | Datas e rotinas no fuso da organização. | ADR-0018 §5 |
| RN-24 | Ministério pai com sub-ministérios ativos não é excluído nem desativado (422 com a lista dos sub-ministérios). | U-12 |
| RN-25 | Pessoa inativada, transferida ou enviada à lixeira sai dos ministérios e cargos da igreja de origem e dos itens de escalas futuras dessa igreja; cada item removido vira vaga em Pendências e o líder é avisado; itens passados e presença ficam. | U-13 |
| RN-26 | Desativar ministério cancela as escalas futuras (publicadas ou rascunho) e avisa os escalados das publicadas; escalas passadas ficam. | U-14 |

## Casos de borda considerados

- Pessoa do ministério **sem conta** pode ser incluída e escalada; recebe avisos pelos contatos da ficha (WhatsApp/e-mail) e aparece no alcance como "sem conta"; só vê a escala depois de criar a conta e ter o vínculo aprovado — fonte: P2 FR-057; ADR-0019 §4; U-03.
- Paulo é líder da Mídia e baterista na Banda: na opção "Escala" vê a escala da Banda como voluntário e tem o painel só da Mídia — P2 AC-001; RN-03.
- Delegado deixa de ser membro do ministério → a delegação deixa de valer — RN-05 (P2 BR-021).
- Líder da Mídia (pai) monta a escala da Iluminação (filho); o líder da Iluminação não monta a da Projeção — P2 AC-004; RN-03.
- Membro com acesso revogado na organização perde liderança e delegações no pedido seguinte — ADR-0017 §2 (fail-closed), ADR-0003 §11.
- Culto alterado (horário) depois da publicação → avisos de conflito recalculados para quem monta; escalados avisados — ADR-0018 §1.
- Troca pedida a menos de 2 dias → recusada com mensagem — RN-14; P2 AC-008.
- Pesquisa de clima com 4 respostas → sem resultado; com 5 → agregados — RN-19; P2 AC-010.
- Link compartilhado aberto sem sessão → login e volta ao destino — U-02; ADR-0019 §5; P2 AC-009.
- Excluir ou desativar ministério pai com sub-ministérios ativos → bloqueado — RN-24 (U-12).
- Pessoa inativada, transferida ou na lixeira → sai dos ministérios, cargos e escalas futuras da igreja de origem, com vagas em Pendências — RN-25 (U-13). Se ocupava cargo com liderança, o cargo fica vago e aparece à secretaria.
- Desativar ministério com escalas futuras → canceladas e escalados avisados — RN-26 (U-14).

## Critérios de aceite

**Base da área do membro**
- [ ] Uma pessoa cria a conta na entrada `membro`, escolhe a igreja e gera pedido de vínculo; até a secretaria decidir, não vê nenhuma escala; a secretaria liga a uma Pessoa existente, cria a Pessoa ou recusa no painel (ADR-0003 §6).
- [ ] Rotas `/api/v1/membro/*` respondem com o ator "membro" da organização ativa, sem elevação; conta sem acesso ativo só chega às rotas da própria conta e do pedido de vínculo.

**Liderança e estrutura**
- [ ] P2 AC-001: cargo com liderança dá o painel do líder do ministério na conta do ocupante, que continua vendo as escalas onde serve.
- [ ] P2 AC-002: trocar o ocupante tira o painel do anterior no pedido seguinte e registra a troca na auditoria.
- [ ] P2 AC-003: delegado monta e publica, não cria cargo nem delega; retirada tira o acesso.
- [ ] P2 AC-004: hierarquia Mídia/Projeção/Iluminação/Audiovisual conforme RN-03; o pai vê a escala consolidada.
- [ ] Negação de liderança devolve 403 com motivo codificado e registra `escalas.lideranca.denied` (ADR-0017 "Observabilidade").
- [ ] Ministério com escalas só é excluído digitando o nome; função usada só é desativada (RN-15).
- [ ] Ministério pai com sub-ministérios ativos não é excluído nem desativado (RN-24); desativar ministério cancela escalas futuras e avisa (RN-26).
- [ ] Pessoa inativada, transferida ou na lixeira sai de ministérios, cargos e escalas futuras da igreja de origem, com vagas em Pendências (RN-25).

**A — Núcleo**
- [ ] Programação fixa gera os cultos do mês seguinte sem duplicar e pulando dias sem culto (RN-16, RN-17).
- [ ] P2 AC-005: conflito de horário aparece e não bloqueia a publicação; conflitos consideram todas as igrejas.
- [ ] P2 AC-007: rascunho esconde; republicar mantém confirmações de quem continua na função.
- [ ] Voluntário confirma ou recusa só itens seus de escala publicada; presença só a partir do dia do culto (RN-13).
- [ ] Mudança em escala publicada registra quem saiu e quem entrou.

**B — Montagem assistida**
- [ ] P2 AC-006: preenchimento automático segue RN-11 e nada é gravado até salvar.
- [ ] Montar o mês salva e publica todos os cultos do mês do ministério de uma vez.
- [ ] Pesquisa de disponibilidade alimenta o preenchimento; depois do prazo não aceita resposta.
- [ ] Piloto gera rascunho no dia configurado e nunca publica.
- [ ] Cobrança segue RN-18.

**C — Engajamento**
- [ ] P2 AC-008: troca recusada a menos de 2 dias; troca livre efetiva no aceite e avisa os dois e o líder; com aprovação, vai às pendências.
- [ ] Vaga oferecida e escala aberta: o primeiro que aceita/inscreve assume até completar.
- [ ] "Quero servir" aprovado inclui o membro no ministério.
- [ ] Aniversário respeita RN-20.

**D — Domingo e acompanhamento**
- [ ] Check-in pelo QR registra presença da Pessoa da sessão no culto do dia da igreja.
- [ ] Modo domingo atualiza sozinho e marca falta em lote para quem não chegou.
- [ ] Pendências listam os itens de P2 FR-052 com as regras RN-21.
- [ ] P2 AC-010: clima com 4 respostas não mostra resultado; com 5 mostra agregados; nenhuma resposta tem Pessoa, hora ou IP no banco.
- [ ] Relatórios, dashboard e relatório mensal respeitam o alcance de quem lê (líder: seus ministérios; secretaria: sua igreja).
- [ ] P2 AC-009: link da mensagem do grupo leva ao login e volta à escala.

**Transversal**
- [ ] Todo aviso do módulo passa pela caixa de saída do Oikora com tipo próprio (ADR-0019 §4).
- [ ] Gates da API e do front verdes, com orçamento de tamanho da entrada `membro`.

## Restrições arquiteturais aplicáveis (ADRs)

| ADR | Decisão | Como impacta esta spec |
|---|---|---|
| OIK-ADR-0002 | RLS por organização | Todas as tabelas novas com `organizacao_id` e RLS |
| OIK-ADR-0003 | Conta global, acessos, auto-cadastro, sessão de membro | Base da área do membro; pedido de vínculo; ator membro |
| OIK-ADR-0004 | Autorização recurso × ação × escopo | Permissões novas da secretaria (ministérios, programação, escalas) |
| OIK-ADR-0005 | Auditoria | Cargos, delegações, escala publicada; exceção do clima |
| OIK-ADR-0006 | SPA com entradas `painel` e `membro`, sem PWA | Entrada `membro` nova; features `Programacao` e `Escalas` |
| OIK-ADR-0008 | Caixa de saída, canais, agendador | Tipos de aviso novos; rotinas por data por organização |
| OIK-ADR-0014 | UI Standard | Telas do painel e da área do membro |
| OIK-ADR-0017 | Liderança pelo cargo | Contract `LiderancaDeMinisterio`; capacidades fixas; sem papel do painel |
| OIK-ADR-0018 | Módulos Programação e Escalas | Fronteiras, Contract `Cultos`, eventos de domínio |
| OIK-ADR-0019 | Área do membro web, sem Web Push | Rotas `/membro/*`, `/me` com liderança, sem link público |
| OIK-ADR-0020 | Clima anônimo | Tabelas separadas, fora da auditoria e dos logs |

## Pontos em aberto

- ❓ P2 OPEN-003 — cor por igreja (não bloqueia; a agenda usa a cor do ministério até decidir).
- ❓ P2 OPEN-005 — visibilidade dos participantes no organograma (bloqueia só a task do organograma).
- ❓ Retenção das respostas de clima (ADR-0020 "Lacunas").
