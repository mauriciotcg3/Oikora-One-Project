# Product Document: Oikora One — Escalas de Voluntários

**Status:** `READY_FOR_ARCHITECTURE` (respostas às perguntas abertas e autorização para os ADRs dadas pelo usuário em 2026-12-07; suposições não bloqueantes em §18)
**Origem:** sistema "Escala de Voluntários ITPA" (`escala-voluntarios`, v2026.12.2, PHP + MySQL, somente leitura) + entrevistas com o usuário (2026-12-07, duas rodadas)
**Data:** 2026-12-07

> Convenção de origem: **(Escala)** = comportamento observado no sistema atual (README por etapa, schema e código); **(Usuário)** = confirmado na entrevista; **(Oikora)** = capacidade que o Oikora já tem pela OIK-SPEC-0001. Comportamento do Escala descreve o AS-IS e só vira requisito quando confirmado — o usuário confirmou trazer **todas** as capacidades de escala (grupos A–D, §21), com acesso **somente logado**, e redefiniu a liderança (§5, §9 "Liderança").
> Este documento traz para o Oikora o **domínio de escalas**; o que o Escala fazia por não ter uma plataforma (login, convites, LGPD, auditoria, backup) já existe no Oikora e não é refeito (§7). **Não há migração de dados do Escala**: o Oikora começa do zero (Usuário).

## 1. Overview

Os ministérios das igrejas (Louvor, Recepção, Mídia, Kids…) organizam quem serve em cada culto. Hoje isso é feito no Escala, um sistema separado do Oikora com cadastro próprio de voluntários, igrejas e usuários. Este documento define o módulo **Escalas** do Oikora: a secretaria estrutura os ministérios da igreja (inclusive ministérios formados por outros ministérios) e os cargos de liderança; o líder — que também é um membro que serve — monta a escala no **painel do líder** e pode delegar essa tarefa; os membros veem a escala dos ministérios de que fazem parte na opção **"Escala"** da própria conta.

## 2. Problem Statement

- O voluntário existe duas vezes: como Pessoa no Oikora e como voluntário no Escala, com telefone, aniversário, foto e consentimento LGPD mantidos em paralelo (Escala).
- Acessos, convites, auditoria e LGPD foram reimplementados no Escala, com regras diferentes das do Oikora.
- A operação depende de links sem senha (link pessoal do mês, link do grupo, link de disponibilidade) protegidos só por token e pelos 4 últimos dígitos do WhatsApp (Escala) — no Oikora o membro entra **com conta** (Usuário).
- No Escala, líder é um perfil de usuário à parte; na igreja, o líder é um membro que também serve, pode servir em outros ministérios e pode passar a escala para outra pessoa (Usuário).
- Ministérios grandes (ex.: Mídia) são formados por equipes com líderes próprios (Projeção, Iluminação, Audiovisual), o que o Escala não representa (Usuário).

## 3. Objectives

1. Um único cadastro: o voluntário é a Pessoa do Oikora, com conta vinculada à sua igreja; ministérios, funções e regras de serviço se penduram nela.
2. A secretaria estrutura ministérios, sub-ministérios e cargos de liderança da igreja e troca o líder quando precisar.
3. O líder (ou quem ele delegar) monta a escala do mês do seu ministério em minutos, com avisos de conflito e sugestão automática revisada.
4. O membro vê a escala dos seus ministérios, confirma, recusa, troca e marca indisponibilidade pela própria conta (web ou app), com aviso no celular.
5. Presença registrada no culto e acompanhamento da saúde das equipes pela liderança.

## 4. Success Criteria

- Os membros que servem nas 3 igrejas criam conta no Oikora vinculada à sua igreja e veem a escala dos seus ministérios na opção "Escala" (Usuário).
- Os líderes (e delegados) montam e publicam a escala do mês só no Oikora.
- O Escala deixa de ser usado, sem migração de dados (Usuário).

## 5. Actors

| ID | Actor | Role | Objective | Allowed actions | Restrictions |
|---|---|---|---|---|---|
| ACTOR-001 | Administrador da denominação | Gestão | Acompanhar todas as igrejas | Tudo da Secretaria nas 3 igrejas; relatórios gerais; clima geral | — |
| ACTOR-002 | Secretaria (por igreja) | Estrutura | Organizar os ministérios da igreja | Criar, editar, desativar e excluir ministérios e sub-ministérios; criar cargos (com ou sem liderança) e atribuí-los a membros; trocar o líder; cultos, programação fixa e dias sem culto; incluir membros em ministérios; relatório mensal da igreja | Só as igrejas do seu escopo (papel do painel, OIK-SPEC-0001) |
| ACTOR-003 | Líder de ministério | Montagem e cuidado | Montar a escala e cuidar da equipe | Painel do líder: funções, equipes, membros do ministério, montar/publicar escalas, delegar "criar escala", pesquisa de disponibilidade, piloto, presença, pendências, avisos, relatórios do ministério | É um membro com cargo de liderança no ministério; só os ministérios que lidera (e os sub-ministérios, §10 BR-018); continua podendo servir em qualquer ministério |
| ACTOR-004 | Escalador delegado | Montagem | Montar a escala no lugar do líder | Painel do líder restrito à montagem da escala (BR-020) | Membro do ministério que recebeu do líder a permissão "criar escala"; o líder pode retirar |
| ACTOR-005 | Voluntário (membro que serve) | Serviço | Saber quando serve e responder | Opção "Escala": ver a escala dos seus ministérios, confirmar/recusar, marcar indisponibilidade, trocar, assumir vaga, inscrever-se em escala aberta, responder pesquisas, check-in | Só com conta vinculada à igreja (Usuário) |
| ACTOR-006 | Membro com conta | Participação | Conhecer os ministérios e pedir para servir | "Quero servir"; ver o organograma (COULD, §21) | Não vê escalas de ministérios de que não participa |

**Liderança não é papel do painel administrativo** (Usuário): o líder é um membro que, por ter um cargo com a opção "liderança", ganha o painel do líder na própria conta. A secretaria opera o painel administrativo do Oikora como hoje.

## 6. Scope (In Scope)

Todos os grupos confirmados pelo usuário (2026-12-07):

- **Liderança e estrutura:** ministérios por igreja, sub-ministérios (ministério formado por outros), cargos com ou sem liderança atribuídos a membros, troca de líder, delegação de "criar escala", painel do líder, opção "Escala" do membro.
- **A. Núcleo da escala:** funções (quantidade padrão, ordem, ícone, roteiro, tempo de chegada); membros do ministério com funções que sabem (apto/aprendiz); agenda de cultos, programação fixa, dias sem culto e feriados; escala por culto e ministério com avisos de conflito; rascunho e publicação; confirmação e recusa; indisponibilidade; presença.
- **B. Montagem assistida:** preenchimento automático, regras por pessoa, aprendiz, equipes fixas e rodízio, montar o mês, pesquisa de disponibilidade, substituição, piloto automático, cobrança automática.
- **C. Engajamento:** troca de dia entre voluntários (livre ou com aprovação), vaga oferecida, escala aberta, "Quero servir", avisos do ministério, agradecimento do mês, aniversários da equipe e parabéns, repertório.
- **D. Domingo e acompanhamento:** check-in por QR Code, modo domingo, pendências, dashboard, relatórios de participação e do culto, relatório mensal, alcance dos avisos, voluntários para procurar, promoção de aprendiz, resumo semanal do líder, pesquisa de clima, escala do mês em imagem/PDF e mensagem pronta para o grupo do WhatsApp.
- **COULD:** organograma da igreja (FR-008).

## 7. Out of Scope

Já existe no Oikora e **não** é refeito por este módulo (o Escala só tinha porque era isolado):

| Capacidade do Escala | No Oikora |
|---|---|
| Login, senha, esqueci a senha, trocar senha no 1º acesso, manter conectado, reautenticação | Identidade (OIK-ADR-0003) |
| Usuários, perfis, convites de acesso | Identidade + Autorização; conta do membro pela área do membro (product 0001) |
| Cadastro de igrejas e cores | Organização (T-24/T-39) |
| Dados pessoais, foto, aniversário, menor e responsável | Ficha da Pessoa (OIK-SPEC-0001) |
| Consentimento, "Meus dados", pedidos do titular, retenção | LGPD de Pessoas (product 0001 FR-024) |
| Auditoria encadeada e alertas | Auditoria (OIK-ADR-0005/0015) |
| Backup, restauração, saúde do sistema, modo manutenção, versões | Operação (OIK-ADR-0010/0011) |
| Notificações push, e-mail, WhatsApp | Avisos (OIK-ADR-0008) — este módulo só cria os tipos de aviso |
| Ajuda por tela e tour | UI Standard (OIK-ADR-0014, ajuda contextual) |
| Importar planilha de voluntários | Não se aplica: sem migração (Usuário) |

Também fora:

- **Migração de dados do Escala** (voluntários, ministérios, histórico): o Oikora começa do zero; os membros criam a própria conta vinculada à igreja (Usuário, resolve OPEN-001).
- **Links sem senha** para o membro (link pessoal do mês, link do grupo, link de disponibilidade, `servir.php` público, "Quero servir" anônimo) (Usuário).
- **Integração com Google Agenda e Agenda do iPhone** — desejada, fica para depois (Usuário, resolve OPEN-002).

## 8. Business Capabilities

| Capability | Grupo |
|---|---|
| Estruturar ministérios, sub-ministérios, cargos e liderança por igreja | Liderança |
| Delegar a montagem da escala | Liderança |
| Manter a agenda de cultos da igreja | A |
| Montar, publicar e ajustar escalas | A, B |
| Ver e responder à escala (membro) | A, C |
| Registrar presença no culto | A, D |
| Planejar o mês com disponibilidade e sugestão | B |
| Cobrir faltas: substituição, troca, vaga aberta, escala aberta | B, C |
| Engajar e cuidar da equipe | C, D |
| Acompanhar a saúde dos ministérios | D |

## 9. Functional Requirements

### Liderança e estrutura

| ID | Requisito | Origem |
|---|---|---|
| FR-001 | A secretaria cria, renomeia, desativa e exclui ministérios da sua igreja (nome único na igreja, descrição, cor). | Usuário; Escala (Etapas 2, 5) |
| FR-002 | Excluir ministério sem escalas é direto; com histórico, o sistema recomenda desativar e só apaga tudo se a secretaria digitar o nome do ministério. | Escala (Etapa 5) |
| FR-003 | Ao criar ou editar um ministério, a secretaria pode vinculá-lo a um ministério pai: o ministério pai é formado pelos sub-ministérios (ex.: Mídia = Projeção + Iluminação + Audiovisual), cada um com líder e escala próprios. | Usuário |
| FR-004 | A secretaria cria cargos no ministério (ex.: "Liderança da Mídia", "Liderança do Vocal") e marca em cada cargo a opção **liderança**. Cargo com liderança dá ao membro o painel do líder daquele ministério; cargo sem liderança só identifica a pessoa no ministério e no organograma. | Usuário |
| FR-005 | A secretaria atribui o cargo a um membro da igreja (Pessoa com conta vinculada à igreja) e pode trocá-lo: ao trocar o líder, o anterior perde o painel daquele ministério na hora e continua como membro e voluntário; a mudança fica registrada (quem, quando, de/para). | Usuário |
| FR-006 | O líder concede a membros do seu ministério a permissão **"criar escala"** e pode retirá-la; quem a recebe monta a escala junto com o líder (ex.: Paulo, líder da Mídia, delega a Fernando; os dois montam). | Usuário |
| FR-007 | O membro com conta tem a opção **"Escala"**: escalas publicadas dos ministérios de que faz parte (todos os nomes, com destaque para os seus dias), suas próximas escalas e o histórico. Quem tem cargo de liderança ou "criar escala" vê também o acesso ao painel do líder. | Usuário |
| FR-008 | **(COULD)** Organograma da igreja: ministérios, sub-ministérios, cargos com seus ocupantes e participantes, para os membros saberem quem lidera e quem serve em cada ministério. | Usuário ("fica como pensamento") |

### A — Núcleo

| ID | Requisito | Origem |
|---|---|---|
| FR-010 | Cada ministério tem funções com nome, descrição, quantidade padrão de pessoas por culto, ordem (arrastar), ícone (sugerido pelo nome), roteiro passo a passo e "chegar X min antes". Função nunca usada pode ser excluída; usada, só desativada. Mantidas pelo líder ou pela secretaria. | Escala (Etapas 2, 5, 11, 25, 28) |
| FR-011 | A secretaria e o líder incluem membros no ministério e marcam as funções que cada um sabe, como **apta** ou **aprendendo**. Uma Pessoa pode servir em vários ministérios, inclusive em outra igreja da organização; o líder de outra igreja vê os dados pessoais só para leitura. | Escala (Etapas 2, 8, 21) + Usuário |
| FR-012 | Cada membro que serve pode ter regras de serviço: dias da semana, períodos (manhã/tarde/noite), máximo de vezes por mês, só 1 culto por dia, prefere servir junto com outra pessoa. | Escala (Etapa 8) |
| FR-013 | A secretaria cadastra cultos/eventos da igreja (título, tipo culto/reunião/evento/especial, data, início, fim, recado), com repetição semanal. | Escala (Etapa 3) |
| FR-014 | Programação fixa por igreja: dia, horário, toda semana ou semanas do mês (1ª…5ª, última); prévia do mês para desmarcar datas; "criar cultos agora"; criação automática dos cultos do mês seguinte num dia configurável (padrão dia 1), sem duplicar. | Escala (Etapa 19) |
| FR-015 | Dias sem culto por igreja (até 62 dias, com motivo); o administrador da denominação pode bloquear para todas. Se já houver culto no período, pede confirmação, cancela o culto, avisa escalados e líderes e oferece mensagem pronta para o grupo. Dia bloqueado recusa novo culto e é pulado pela programação fixa. | Escala (Etapa 32) |
| FR-016 | Agenda em calendário e lista: cultos com a situação da escala (completa, faltam vagas/rascunho, sem escala), feriados nacionais (fixos e móveis) e dias sem culto. | Escala (Etapas 3, 19.1) |
| FR-017 | A escala de um culto é por ministério e organizada por função. Ao escolher pessoas, o sistema avisa (sem bloquear): indisponível, já escalado em horário sobreposto em outro ministério, mesma pessoa repetida, quantas vezes já serviu no mês, regra pessoal quebrada e deslocamento entre igrejas com menos de 1h30 de intervalo. | Escala (Etapas 3, 8, 21) |
| FR-018 | Quem monta a escala copia a anterior, salva como rascunho e publica. Voltar para rascunho esconde a escala dos membros; confirmações são mantidas para quem continua na mesma função. | Escala (Etapa 3) |
| FR-019 | No ministério pai, o painel mostra a escala do culto consolidada (todos os sub-ministérios); cada sub-ministério é montado por seu líder ou delegados (BR-018). | Usuário |
| FR-020 | O voluntário confirma ou avisa que não pode (com observação) em cada escala sua. | Escala (Etapa 3) + Usuário |
| FR-021 | O voluntário cadastra períodos em que não pode servir (início, fim, motivo). | Escala (Etapa 3) |
| FR-022 | Presença e falta são marcadas na escala publicada a partir do dia do culto e aparecem no histórico do voluntário e nos relatórios. | Escala (Etapa 5) |
| FR-023 | Visão do painel do líder "Escalas": próximos 30 dias, filtro "Pedem atenção". | Escala (Etapa 3) |
| FR-024 | A mudança de uma escala já publicada (quem saiu e quem entrou) fica registrada. | Escala (Etapa 20) |

### B — Montagem assistida

| ID | Requisito | Origem |
|---|---|---|
| FR-030 | "Preencher vagas automaticamente" na escala do culto e no mês: só quem sabe a função, pula indisponíveis, quem marcou "não posso" na pesquisa, quem está no mesmo horário e quem quebraria regra pessoal; prioriza quem serviu menos no mês e está há mais tempo sem servir. Não grava: quem monta revisa. | Escala (Etapa 7) |
| FR-031 | Aprendiz só é escalado automaticamente como pessoa extra junto de alguém apto. | Escala (Etapa 8) |
| FR-032 | Montar o mês: todos os cultos do mês de um ministério numa tela, painel de distribuição por pessoa ao vivo, salvar e publicar tudo de uma vez. | Escala (Etapa 7) |
| FR-033 | Equipes fixas por ministério (função → pessoa); aplicar uma equipe na escala ou rodízio das equipes no mês. | Escala (Etapa 8) |
| FR-034 | Pesquisa de disponibilidade do mês: quem monta abre a pesquisa com prazo; cada membro do ministério marca, na própria conta, os cultos em que não pode, com recado opcional; quem monta vê quem respondeu e quem não pode em cada culto. As respostas alimentam o preenchimento automático. | Escala (Etapas 7, 31) + Usuário |
| FR-035 | Quem respondeu "não posso" mostra até 3 substitutos disponíveis, com "Convidar" e "Colocar no lugar" (registra a substituição). | Escala (Etapa 7) |
| FR-036 | Piloto automático por ministério: dia de abrir a pesquisa e dia de gerar o rascunho; o rascunho nunca é publicado sozinho; botão para gerar na hora. Avisa o líder e os delegados. | Escala (Etapas 11, 31) |
| FR-037 | Cobrança automática: lembrete a quem não confirmou até 3 dias antes; na véspera (após 12h) o líder recebe quem continua sem responder. | Escala (Etapa 11) |

### C — Engajamento

| ID | Requisito | Origem |
|---|---|---|
| FR-040 | Troca de dia: o voluntário propõe a troca a uma ou mais pessoas; só aparecem trocas que funcionam para os dois (mesmo ministério, cada um sabe a função do outro, ninguém indisponível, sem conflito, sem quebrar regra pessoal). Quem aceitar primeiro fica. | Escala (Etapa 13) |
| FR-041 | Por ministério, a troca é livre (efetiva no aceite; os dois e o líder são avisados) ou com aprovação do líder. Pedido até 2 dias antes do culto; sem resposta expira e quem pediu é avisado para buscar substituto. | Escala (Etapa 13) |
| FR-042 | Vaga oferecida: ao recusar, o voluntário (ou quem monta) oferece a vaga; quem pode cobrir vê "Vagas abertas" e o primeiro que aceitar assume. | Escala (Etapa 8) |
| FR-043 | Escala aberta: quem monta escolhe função, quantidade, prazo e quem pode (ministério ou igreja toda); cada membro se inscreve até completar; aparece em "Oportunidades para servir". | Escala (Etapa 14) + Usuário |
| FR-044 | "Quero servir": o membro com conta pede para servir num ministério da sua igreja, com mensagem; o líder aprova (o membro passa a fazer parte do ministério, com boas-vindas) ou recusa. | Escala (Etapa 8) + Usuário |
| FR-045 | Avisos do ministério (título, texto, validade) para os membros do ministério, com notificação. | Escala (Etapa 9) |
| FR-046 | Agradecimento: mensagem pessoal do mês ao voluntário; quem tem notificação recebe no dia 1º. | Escala (Etapa 9) |
| FR-047 | Aniversários da equipe: colegas do mesmo ministério (só dia e mês), "Mandar parabéns" com recado e aviso no dia; o membro pode não mostrar o aniversário à equipe; lista do mês e imagem para o grupo. | Escala (Etapas 9, 11) |
| FR-048 | Repertório por culto (música, tom, link, observação), só nos ministérios que usam repertório; aparece para o voluntário e na mensagem do grupo. | Escala (Etapas 8, 12.1) |

### D — Domingo e acompanhamento

| ID | Requisito | Origem |
|---|---|---|
| FR-050 | QR Code da igreja para imprimir; o voluntário lê e registra a chegada (presença) já autenticado. | Escala (Etapa 8) + Usuário |
| FR-051 | Modo domingo: chegada ao vivo, marcar chegou/falta, ligar ou chamar no WhatsApp, "marcar falta para quem não chegou"; atualiza sozinho. | Escala (Etapas 9, 29) |
| FR-052 | Pendências do painel do líder (com contador): substitutos a escolher, quem não confirmou (lembrete), vagas em aberto, escalas não publicadas, trocas aguardando aprovação, voluntários para procurar, promoção de aprendiz ("Promover" ou "Ainda não" por 30 dias), pedidos "Quero servir", "Quero conversar com meu líder". | Escala (Etapas 7, 9, 11, 13, 19.3) |
| FR-053 | Dashboard para líderes, secretaria e administração: filtros de igreja, ministério e mês; indicadores; gráficos (6 meses, por ministério, por igreja, distribuição por pessoa); próximas escalas; mais escalados; nunca escalados/parados; aniversariantes. | Escala (Etapa 10) |
| FR-054 | Relatórios: participação por ministério e voluntário, quem não foi escalado, taxa de confirmação, comparecimento e faltas, exportação CSV. | Escala (Etapas 4, 5) |
| FR-055 | Relatório do culto (marcadores e texto, após o culto) e histórico. | Escala (Etapa 11) |
| FR-056 | Relatório mensal para a secretaria e a administração: comparação com o mês anterior, por igreja e ministério, pessoas (novos, promovidos, afastados, sobrecarga, aniversariantes), pontos de atenção, próximo mês; versão sem nomes; PDF; aviso no dia 1º. | Escala (Etapa 19.2) |
| FR-057 | Alcance dos avisos: % de membros do ministério com conta, que já entraram e com notificação ativa; lista de quem falta com passo a passo pronto. Lembrete gentil ao membro (no máximo 1 vez por semana). | Escala (Etapa 19) + Usuário (só logado) |
| FR-058 | Resumo semanal: segunda de manhã, cada líder recebe a semana do ministério. | Escala (Etapa 11) |
| FR-059 | Pesquisa de clima trimestral (março, junho, setembro, dezembro, 14 dias, lembrete 3 dias antes do fim; extra sob demanda; textos editáveis), uma resposta por ministério, anônima; resultados só para grupos com 5+ respostas; "Quero conversar com meu líder" vai identificado às pendências. | Escala (Etapa 19.3) |
| FR-060 | Escala do mês (mês, um culto ou cultos escolhidos) como imagem para compartilhar e PDF A4 para o mural. | Escala (Etapas 6, 9, 10.1) |
| FR-061 | Mensagem pronta para o grupo do WhatsApp (título, igreja, culto, data por extenso, recado, funções com emoji e nomes, repertório, link e lembrete), aberta no WhatsApp de quem monta. O link leva à opção "Escala" da conta (com login). | Escala (Etapa 19.4) + Usuário |

## 10. Business Rules

| ID | Regra | Origem |
|---|---|---|
| BR-001 | O voluntário é uma Pessoa do Oikora; não existe cadastro paralelo de voluntário. | Usuário |
| BR-002 | Avisos de conflito nunca bloqueiam a publicação: quem monta decide. | Escala |
| BR-003 | Escala em rascunho não aparece para os membros. | Escala |
| BR-004 | Ninguém é escalado automaticamente numa função que não sabe; aprendiz só como extra junto de alguém apto. | Escala |
| BR-005 | O preenchimento automático e o piloto nunca publicam: geram rascunho para revisão. | Escala |
| BR-006 | Presença só a partir do dia do culto e só em escala publicada. | Escala |
| BR-007 | Troca: até 2 dias antes do culto; vale o primeiro aceite; só entre quem sabe a função do outro, no mesmo ministério, sem quebrar indisponibilidade, horário ou regra pessoal. | Escala |
| BR-008 | Conflitos e regras pessoais contam todos os ministérios e igrejas em que a Pessoa serve. | Escala (Etapa 21) |
| BR-009 | O membro vê e responde às escalas somente com conta vinculada à sua igreja; não há link sem senha. | Usuário |
| BR-010 | O membro vê só as escalas dos ministérios de que faz parte. | Usuário |
| BR-011 | Função usada em escala não é excluída, só desativada; ministério com histórico só é apagado com confirmação pelo nome. | Escala |
| BR-012 | Dia sem culto: novo culto é recusado; programação fixa pula; desbloquear não recria cultos. | Escala |
| BR-013 | Pesquisa de clima é anônima: resposta sem Pessoa, sem horário e sem IP; resultado só com 5+ respostas no grupo; comentários embaralhados; não vai para a auditoria. | Escala |
| BR-014 | Aniversário não aparece para a equipe se a Pessoa optou por não mostrar ou, sendo menor, sem autorização do responsável. | Escala (Etapas 11, 16) |
| BR-015 | Voluntários para procurar: 60+ dias sem servir ou 2 faltas nas últimas 3 escalas. Promoção de aprendiz: 4 serviços como aprendiz com presença. | Escala |
| BR-016 | Liderança vem do cargo: só cargo com a opção "liderança" dá o painel do líder, e só do ministério do cargo. Não depende de papel do painel administrativo. | Usuário |
| BR-017 | Ser líder não impede servir: o líder é membro e pode ser voluntário em qualquer ministério, inclusive no que lidera. | Usuário |
| BR-018 | Hierarquia: o líder do ministério pai vê a escala consolidada e monta a de todos os sub-ministérios; o líder (e os delegados) do sub-ministério montam só o seu. | Usuário (exemplo da Mídia) + ASSUMPTION-005 |
| BR-019 | Ao trocar o ocupante de um cargo de liderança, o anterior perde o painel daquele ministério na hora; as delegações "criar escala" do ministério continuam até o novo líder retirá-las. | Usuário + ASSUMPTION-007 |
| BR-020 | "Criar escala" (delegado) permite: montar, preencher automaticamente, publicar, pesquisa de disponibilidade, substituição, presença e pendências da escala. Não permite: cargos, delegações, funções, membros do ministério, avisos do ministério, piloto e relatórios. | ASSUMPTION-006 |
| BR-021 | Só membro do ministério (ou do ministério pai) pode receber "criar escala"; só membro da igreja com conta pode ocupar cargo. | Usuário |

## 11. Processes / Flows

```text
FLOW-001 — Estruturar o ministério (Usuário)
Trigger: a igreja organiza um ministério.
1. A secretaria cria o ministério (e, se for o caso, liga-o a um ministério pai).
2. A secretaria cria o cargo de liderança (opção "liderança") e o atribui a um membro com conta.
3. O membro passa a ver o painel do líder daquele ministério.
4. O líder inclui membros, marca as funções que sabem e, se quiser, delega "criar escala".
Result: ministério pronto para escalar.
```

```text
FLOW-002 — Montar o mês
Trigger: piloto automático (dia da pesquisa) ou quem monta abre a pesquisa.
1. Cultos do mês seguinte existem (programação fixa, FR-014).
2. Pesquisa de disponibilidade aberta (FR-034); membros respondem na opção "Escala" até o prazo.
3. Rascunho gerado (piloto ou "preencher automaticamente", FR-030/036).
4. Líder ou delegado revisa no "Montar o mês" (avisos de conflito) e publica.
5. Membros são avisados e veem a escala na opção "Escala"; confirmam ou recusam (FR-020).
Result: escalas do mês publicadas.
```

```text
FLOW-003 — Cobrir uma recusa
Trigger: voluntário responde "não posso".
1. Líder e delegados são avisados; podem oferecer a vaga (FR-042) ou escolher substituto (FR-035).
2. Alternativa do voluntário: propor troca (FR-040/041).
3. Sem cobertura até a véspera, aparece em Pendências (FR-052).
Result: vaga preenchida ou pendente visível.
```

```text
FLOW-004 — Trocar o líder (Usuário)
1. A secretaria atribui o cargo de liderança a outro membro.
2. O anterior perde o painel daquele ministério; o novo passa a ver; a troca é registrada.
Result: liderança atualizada sem perder escalas nem histórico.
```

```text
FLOW-005 — Domingo
1. Voluntário lê o QR da igreja e registra a chegada (FR-050).
2. Líder acompanha no modo domingo e marca faltas (FR-051).
3. Após o culto, relatório do culto (FR-055).
Result: presença registrada; histórico e relatórios atualizados.
```

## 12. States / Lifecycles

- **Cargo:** vago ⇄ ocupado (troca de ocupante registrada).
- **Delegação "criar escala":** concedida → retirada.
- **Escala (culto × ministério):** `rascunho` ⇄ `publicada`.
- **Item da escala (pessoa × função):** `pendente` → `confirmado` | `recusado` | `substituicao`; presença `presente` | `falta` (a partir do dia).
- **Troca:** `proposta` → `aguardando_lider` → `concluida` | `reprovada`; ou `recusada` | `cancelada` | `expirada`.
- **Inscrição "Quero servir":** `pendente` → `aprovada` | `recusada`.
- **Escala aberta:** aberta → completa | encerrada (prazo).
- **Pesquisa de disponibilidade / clima:** aberta → encerrada.

## 13. Functional Permissions

| Ação | Admin denominação | Secretaria | Líder | Delegado | Membro/voluntário |
|---|---|---|---|---|---|
| Criar/editar/excluir ministério e sub-ministério | ✓ | sua igreja | — | — | — |
| Criar cargos e trocar ocupantes (inclusive líder) | ✓ | sua igreja | — | — | — |
| Cultos, programação fixa, dias sem culto | ✓ (todas) | sua igreja | — | — | — |
| Incluir membros no ministério e marcar funções | ✓ | sua igreja | seus ministérios | — | — |
| Funções, equipes, roteiro, repertório, avisos, piloto | ✓ | sua igreja | seus ministérios | — | — |
| Delegar / retirar "criar escala" | — | — | seus ministérios | — | — |
| Montar/publicar escala, pesquisa, substituição, presença, pendências | ✓ | sua igreja | seus ministérios | ministério delegado | — |
| Dashboard e relatórios do ministério | ✓ | sua igreja | seus ministérios | — | — |
| Relatório mensal | ✓ | sua igreja | — | — | — |
| Clima | geral | sua igreja | seu ministério (5+) | — | responder |
| Opção "Escala": ver escalas dos seus ministérios, responder, trocar, indisponibilidade, check-in | — | — | ✓ (como membro) | ✓ (como membro) | ✓ |
| Organograma (COULD) | ✓ | ✓ | ✓ | ✓ | ✓ (OPEN-005) |

## 14. Functional Data

Ministério (igreja, ministério pai) · Cargo (nome, opção liderança) e ocupante, com histórico · Delegação "criar escala" · Membro do ministério (Pessoa × ministério) · Função (ícone, ordem, roteiro, chegada) · Função que a Pessoa sabe (apto/aprendiz, promoção adiada) · Regras de serviço da Pessoa · Equipe fixa e membros · Culto/evento · Programação fixa · Dia sem culto · Escala · Item da escala (status, resposta, presença, cobrança, aviso) · Indisponibilidade (período ou culto) · Substituição · Troca · Vaga oferecida · Escala aberta e inscrições · Inscrição "Quero servir" · Aviso do ministério · Agradecimento · Parabéns · Repertório · Relatório do culto · Piloto · Pesquisa de disponibilidade · Pesquisa de clima (respostas anônimas, participação, pedidos de conversa).

## 15. Integrations

- **Avisos do Oikora** (push no app, e-mail, WhatsApp, caixa de avisos): escalado, lembrete na véspera, "fulano não pode", vaga aberta, troca, inscrição, cobrança, resumo semanal, relatório mensal pronto, agradecimento, aniversário da equipe, aviso do ministério, piloto, culto cancelado, cargo atribuído/retirado, delegação concedida/retirada.
- **WhatsApp de quem monta** (link de compartilhamento, sem API): mensagem pronta para o grupo e para pessoas.
- **Google Agenda / Agenda do iPhone:** fora desta fase (Usuário).

## 16. Non-functional Requirements

| ID | Requisito | Origem |
|---|---|---|
| NFR-001 | A opção "Escala" e o painel do líder funcionam bem em Android simples e no app (OIK-ADR-0007). | Usuário (product 0001) |
| NFR-002 | Montar o mês de um ministério com ~30 voluntários e ~12 cultos responde sem espera perceptível ao trocar pessoas. | Escala (Etapa 24) |
| NFR-003 | Modo domingo atualiza sozinho (o Escala usa 30 s). | Escala |
| NFR-004 | Mesmas regras de interface do Oikora (OIK-ADR-0014). | Oikora |
| NFR-005 | Toda mudança de cargo, delegação e escala publicada é auditável (quem, quando, de/para). | Usuário + Oikora |

## 17. Acceptance Criteria (principais)

```gherkin
AC-001 — Liderança pelo cargo
Dado o cargo "Liderança da Mídia" com a opção liderança atribuído a Paulo,
quando Paulo entra na própria conta,
então vê o painel do líder da Mídia e continua vendo, na opção "Escala", a escala da Banda, onde é baterista.

AC-002 — Troca de líder
Dado Paulo líder da Mídia, quando a secretaria atribui o cargo a Fernando,
então Paulo deixa de ver o painel da Mídia na hora, Fernando passa a ver e a troca fica registrada.

AC-003 — Delegação
Dado Paulo líder da Mídia, quando ele concede "criar escala" a Fernando,
então Fernando monta e publica escalas da Mídia, mas não cria cargos nem delega;
quando Paulo retira, Fernando perde o acesso.

AC-004 — Ministério formado por outros
Dada a Mídia com Projeção (Paulo), Iluminação (Maurício) e Audiovisual (Allan),
então Maurício monta só a Iluminação, Allan só o Audiovisual,
e Paulo, líder da Mídia, vê a escala consolidada e monta qualquer uma das três.

AC-005 — Conflito não bloqueia
Dado um voluntário já escalado às 19h em outro ministério,
quando quem monta o escolhe para o culto das 19h,
então o sistema mostra o aviso de horário e permite publicar.

AC-006 — Preenchimento automático
Dado um culto com 3 vagas e candidatos com indisponibilidade, regra pessoal e aprendiz,
quando quem monta pede "preencher automaticamente",
então só aptos sem impedimento são sugeridos, priorizando quem serviu menos no mês,
e nada é gravado até salvar.

AC-007 — Rascunho escondido
Dada uma escala publicada que volta para rascunho,
então os membros deixam de vê-la e, ao republicar, quem continuou na mesma função mantém a confirmação.

AC-008 — Troca de dia
Dado um pedido de troca a 1 dia do culto, então o sistema recusa o pedido.
Dado um pedido aceito em ministério com troca livre, então as duas escalas são trocadas e os dois e o líder são avisados.

AC-009 — Só logado
Dado um membro sem conta, quando o líder compartilha a escala no grupo,
então o link leva ao login/criação de conta, nunca a uma página sem senha.

AC-010 — Clima anônimo
Dado um ministério com 4 respostas, então o líder não vê resultado; com 5, vê os agregados sem identificação.
```

## 18. Assumptions

- ASSUMPTION-001: a denominação do Escala (ITPA, 3 igrejas) é a mesma organização do Oikora.
- ASSUMPTION-002: as funções de ministério (Vocal, bateria, câmera) são diferentes da lista `funcao` da ficha da Pessoa (cargos eclesiásticos, T-29 da OIK-SPEC-0001) e dos cargos de ministério deste documento.
- ASSUMPTION-003: a conta do membro e o vínculo à igreja vêm da área do membro do Oikora (product 0001: auto-cadastro, vínculo confirmado pela secretaria), ainda não construída; o módulo Escalas depende dela.
- ASSUMPTION-004: ministério pertence a uma igreja (cada igreja tem sua estrutura); relatórios da denominação agrupam por nome.
- ASSUMPTION-005: hierarquia de um nível (pai → sub-ministérios); um sub-ministério não tem filhos.
- ASSUMPTION-006: o delegado só monta a escala (BR-020), não administra o ministério.
- ASSUMPTION-007: delegações sobrevivem à troca de líder até o novo líder retirá-las.
- ASSUMPTION-008: um ministério pode ter mais de um cargo com liderança (ex.: líder e vice), todos com o painel.
- ASSUMPTION-009: membro do sub-ministério é tratado como membro do ministério pai para ver a escala consolidada e receber avisos do pai.

## 19. Open Questions

| ID | Pergunta | Status |
|---|---|---|
| OPEN-001 | Migrar os dados do Escala? | Resolvida (2026-12-07) — não; começa do zero e os membros criam conta vinculada à igreja. |
| OPEN-002 | Agenda no celular sem login? | Resolvida (2026-12-07) — integração com Google Agenda e Agenda do iPhone fica para depois. |
| OPEN-003 | Cor por igreja (o Escala usa roxo/laranja/azul) — a igreja do Oikora ganha cor própria? | Aberta, não bloqueante |
| OPEN-004 | O painel do líder vai antes das telas do membro? | Resolvida (2026-12-07) — o líder é um membro; painel do líder e opção "Escala" ficam na conta do membro. |
| OPEN-005 | Organograma: quem vê os participantes de cada ministério — todos os membros da igreja ou só os do ministério? | Aberta, não bloqueante (COULD) |

## 20. Architecture Considerations

```text
ARCHITECTURE_CONSIDERATION
Observation: liderança vem de um cargo do ministério atribuído a um membro, não de um papel do painel; o líder pode delegar "criar escala"; ministérios têm pai e filhos.
Why it may matter architecturally: OIK-ADR-0004 prevê "ministério" como tipo de escopo extensível; o alcance do líder e do delegado precisa vir desses dados, com herança do pai para os filhos.
```

```text
ARCHITECTURE_CONSIDERATION
Observation: o membro e o líder usam a própria conta (web e app); a área do membro e o app ainda não existem; a secretaria usa o painel.
Why it may matter architecturally: as telas do líder e do membro dependem da entrada `membro` e/ou do app (OIK-ADR-0006/0007), com as rotas do líder fora do grupo `painel`.
```

```text
ARCHITECTURE_CONSIDERATION
Observation: agenda de cultos é base também para Eventos e Kids (BR-014 de product 0001).
Why it may matter architecturally: fronteira entre um módulo de Programação e o módulo de Escalas.
```

```text
ARCHITECTURE_CONSIDERATION
Observation: muitas rotinas por data (programação, piloto, cobrança, véspera, dia 1º, segunda-feira, clima trimestral).
Why it may matter architecturally: agendador e fuso por organização (OIK-ADR-0008).
```

```text
ARCHITECTURE_CONSIDERATION
Observation: pesquisa de clima precisa ser anônima de verdade, inclusive para administradores e auditoria.
Why it may matter architecturally: exceção à auditoria de escrita (OIK-ADR-0005).
```

```text
ARCHITECTURE_CONSIDERATION
Observation: imagem e PDF da escala do mês, relatório mensal em PDF, exportação CSV.
Why it may matter architecturally: geração no navegador ou no servidor (fila `pesadas`).
```

## 21. MVP Priorities

O usuário incluiu todos os grupos nesta leva (2026-12-07). Ordem de entrega: **Liderança e estrutura + A** (MUST) → **B** (MUST para substituir o Escala) → **C** → **D**; organograma é COULD. Pré-requisito: conta do membro com vínculo à igreja (área do membro, product 0001).

## Rastreabilidade

| Grupo | Etapas do Escala |
|---|---|
| Liderança | 2 (líderes) — redefinida pelo usuário (cargo, delegação, hierarquia) |
| A | 2, 3, 5, 19, 19.1, 20 (escala), 21, 25, 28, 32 |
| B | 7, 8 (regras, aprendiz, equipes), 11 (piloto, cobrança), 31 |
| C | 8 (troca, quero servir, repertório), 9 (avisos, agradecimento), 11 (aniversários, roteiro), 12.1, 13, 14 (escala aberta) |
| D | 4, 6, 8 (QR), 9 (modo domingo, PDF, procurar), 10, 10.1, 11 (relatório do culto, resumo, promoção), 19 (alcance), 19.2, 19.3, 19.4, 29, 30 |
| Fora (§7) | 1, 9 (esqueci, importar, backup), 10.2 e 27 (agenda), 12, 14 (saúde, LGPD, offline), 15, 16, 17 (link do grupo), 18, 18.1, 20 (auditoria), 20.1, 22, 23, 24, 26 |

## Handoff

```text
READY_FOR_ARCHITECTURE

Product document: docs/product/0002-escalas-de-voluntarios.md
Validated by user: 2026-12-07 (respostas a OPEN-001, 002, 004 e autorização dos ADRs)
Resolved questions: OPEN-001, OPEN-002, OPEN-004
Remaining non-blocking items: OPEN-003, OPEN-005; ASSUMPTION-001 a 009 (confirmar 004–008 na revisão dos ADRs)
Architecture considerations (§20):
  - escopo de liderança por cargo, delegação e hierarquia de ministérios
  - painel do líder e opção "Escala" na conta do membro (área do membro/app)
  - fronteira Programação × Escalas
  - rotinas por data no fuso da organização
  - anonimato da pesquisa de clima
  - geração de imagem/PDF
Recommended next step: ADR Arquiteto → Spec Técnica OIK-SPEC-0006
```
