# ADR-0017: Liderança de ministério pelo cargo, com delegação e hierarquia

**Status:** Aceito — após confirmação do usuário (2026-12-07)
**Data:** 2026-12-07
**Contexto do projeto:** Oikora One — plataforma da denominação (3 igrejas, ~520 membros) que substitui o inChurch módulo a módulo, com plano de atender outras igrejas.
**Identificação:** Produto `OIK-ADR-0017` · Governança `ADR-0045`
**Fonte da verdade:** `oikora-one:docs/adr/0017-lideranca-de-ministerio-pelo-cargo.md`

## Contexto

O documento de produto `docs/product/0002-escalas-de-voluntarios.md` define que o líder de ministério é um **membro** que ocupa um cargo com a opção "liderança" (FR-004, BR-016), criado e atribuído pela secretaria (FR-005); que o líder delega "criar escala" a membros do ministério (FR-006, BR-020); que ministérios podem ser formados por sub-ministérios, com o líder do pai alcançando os filhos (FR-003, BR-018); e que trocar o ocupante tira o acesso na hora (BR-019). O líder **não** é usuário do painel administrativo (§5 do produto 0002; OIK-ADR-0006 §5: pastores e demais papéis não operam o painel no MVP).

O OIK-ADR-0004 fixou o modelo próprio recurso × ação × escopo, com papéis atribuídos a um acesso nos escopos organização, regional ou igreja, e previu "ministério" como tipo de escopo extensível. O OIK-ADR-0003 fixou que o painel exige elevação (senha + 2FA quando aplicável) e que o acesso à organização é conferido a cada requisição.

## Opções consideradas

- **A. Alcance de liderança derivado do cargo** — o módulo Escalas calcula, por requisição, os ministérios que o membro lidera ou em que pode montar escala, a partir de cargos com liderança, delegações e hierarquia; sem papel do painel.
- **B. Papel do painel com escopo `ministerio`** — novo tipo de escopo nas atribuições do OIK-ADR-0004; o líder recebe um papel "Líder" e a delegação vira outra atribuição.
- **C. Cargo gera atribuição de papel** — atribuir o cargo cria/remove automaticamente uma atribuição com escopo `ministerio`.

## Comparação

| Pilar | A. Derivado do cargo | B. Papel com escopo ministério | C. Cargo gera papel |
|---|---|---|---|
| Desempenho | **Bom** — poucas linhas por membro (cargos, delegações, pai/filho), consultadas uma vez por requisição e memoizadas. | **Bom** — usa o cálculo de alcance existente. | **Bom** — idem B. |
| Simplicidade de manutenção | **Bom** — uma fonte da verdade (o cargo); sem sincronização. | **Aceitável** — o alcance de igreja do OIK-ADR-0004 ganha um tipo de escopo com herança pai → filho e delegação; telas de papéis passam a mostrar dados de ministério. | **Ruim** — duas fontes (cargo e atribuição) a manter em sincronia, com risco de órfãos. |
| Boas práticas | **Ótimo** — segue o produto (liderança não é papel do painel); o líder não ganha elevação nem permissões editáveis; menor privilégio por construção. | **Ruim** — leva o líder ao painel (elevação, 2FA de administrador), contra o §5 do produto 0002 e o OIK-ADR-0006 §5. | **Aceitável** — mantém o produto, mas a anti-escalada e a trava do último administrador passam a valer para atribuições geradas por máquina. |
| Escalabilidade | **Bom** — o mesmo padrão serve a líderes de célula e de sala do Kids depois. | **Bom** — escopo extensível como previsto. | **Aceitável** — cada novo tipo de liderança precisa do gerador. |
| Observabilidade / logs | **Bom** — negação com motivo codificado (`nao_lider`, `delegacao_ausente`, `fora_da_hierarquia`) e trilha de cargo/delegação na auditoria. | **Bom** — `authz.denied` existente. | **Aceitável** — a causa de uma negação pode estar no cargo ou na atribuição gerada. |

## Decisão

Adotar a **opção A**.

1. **Dados no módulo Escalas (sob RLS por organização):** `ministerios` (igreja, `ministerio_pai_id` opcional, um nível — ASSUMPTION-005 do produto 0002), `cargos_ministerio` (nome, `lideranca` booleano), `ocupacoes_cargo` (cargo × Pessoa, `desde`, `ate`; o ocupante vigente é o de `ate` nulo; mais de um cargo com liderança por ministério é permitido), `delegacoes_escala` (ministério × Pessoa, concedida por, concedida em, retirada em) e `membros_ministerio` (ministério × Pessoa).
2. **Contract `Escalas\Contracts\LiderancaDeMinisterio`**, calculado por requisição a partir da Pessoa ligada ao acesso da conta na organização ativa (OIK-ADR-0003 §2): `lidera(ministerio)`, `podeMontar(ministerio)`, `ministeriosLiderados()`, `ministeriosQuePodeMontar()`. Regras: cargo com liderança vigente → lidera o ministério **e** os sub-ministérios (BR-018); delegação vigente → pode montar só aquele ministério; liderar implica poder montar. Sem Pessoa ligada ao acesso → sem liderança (fail-closed).
3. **Capacidades fixas, não editáveis:** "liderar" e "montar escala" são capacidades do módulo, fora do catálogo de papéis do painel; o que cada uma libera segue o BR-020 e o §13 do produto 0002. Policies do módulo Escalas consultam o Contract; nenhuma rota do líder fica no grupo `painel` nem exige elevação (rotas da área do membro, OIK-ADR-0019).
4. **Secretaria e administração continuam no OIK-ADR-0004:** o catálogo de permissões ganha permissões novas com escopo igreja/organização (nomes finais na Spec), por exemplo `ministerios.gerir` (ministérios, sub-ministérios, cargos, ocupantes), `ministerios.membros.gerir`, `programacao.gerir` e `escalas.gerir` (montar qualquer escala da igreja). Os papéis prontos recebem essas permissões conforme o §13 do produto 0002.
5. **Troca e retirada valem na hora:** como o alcance é calculado por requisição, encerrar uma ocupação ou retirar uma delegação tira o acesso no pedido seguinte. Delegações não são encerradas pela troca de líder (ASSUMPTION-007); só líder vigente concede ou retira; só membro do ministério (ou do pai) recebe delegação, e só Pessoa com acesso ativo na organização ocupa cargo (BR-021).
6. **Auditoria (OIK-ADR-0005):** `ministerio.cargo_ocupado`, `ministerio.cargo_desocupado`, `ministerio.delegacao_concedida`, `ministerio.delegacao_retirada`, com cargo, ministério, Pessoa de/para e autor.

## Justificativa

O produto define liderança como fato do ministério, não como privilégio administrativo: a opção A faz o código dizer a mesma coisa. Uma fonte da verdade (o cargo) elimina a sincronização da opção C e mantém o líder fora do painel, da elevação e da anti-escalada, que existem para proteger dados de Pessoas (**boas práticas**, **simplicidade**). O cálculo por requisição garante que a troca de líder pedida pela secretaria tenha efeito imediato, como já acontece com a revogação de acessos (OIK-ADR-0003 §11). O volume (dezenas de ministérios, centenas de membros) cabe numa consulta indexada por Pessoa (**desempenho**). O mesmo padrão atende líderes de célula e de sala do Kids quando esses módulos chegarem (**escalabilidade**). Negações com motivo codificado e a trilha de cargos e delegações na auditoria permitem ao suporte responder "por que Fulano não vê o painel" (**observabilidade**).

## Consequências

**Positivas:**
- Troca de líder e retirada de delegação com efeito imediato, sem tocar em papéis.
- O líder usa a própria conta de membro, sem 2FA obrigatório de administrador nem elevação.
- Padrão reutilizável para outras lideranças por estrutura (células, Kids).

**Negativas / trade-offs aceitos:**
- Dois mecanismos de autorização convivem: catálogo de papéis (painel) e liderança pelo cargo (área do membro); a Spec documenta qual rota usa qual.
- Capacidades do líder não são configuráveis pela organização; mudar o que o delegado pode exige alteração de código.
- A hierarquia de um nível é uma suposição; mais níveis exigem rever o cálculo (consulta recursiva).

## Observabilidade — o que precisa ser instrumentado

- **Eventos a logar:** `escalas.lideranca.denied` (ministério, capacidade pedida, motivo codificado `nao_lider`, `delegacao_ausente`, `fora_da_hierarquia`, `sem_pessoa`, `acesso_id`, `request_id`); auditoria de cargos e delegações (decisão 6). Sem dado pessoal além de identificadores.
- **Métricas a expor:** negações de liderança por motivo; ministérios sem líder vigente; delegações ativas por ministério.
- **Alertas a configurar:** pico de `escalas.lideranca.denied` com motivo `sem_pessoa` (acesso sem Pessoa ligada após deploy). Limiares no OIK-ADR-0010.
- **Cenário de incidente validado:** às 3h, Fernando diz que não vê mais o painel da Mídia. O plantão busca `escalas.lideranca.denied` pelo `request_id`: motivo `delegacao_ausente`; na auditoria, `ministerio.delegacao_retirada` às 22h pelo novo líder. Causa identificada sem acionar desenvolvedor.

## Lacunas conhecidas

- Profundidade da hierarquia (ASSUMPTION-005) e permanência das delegações após troca de líder (ASSUMPTION-007) são suposições do produto 0002, a confirmar na revisão da Spec.
- Nomes finais das permissões novas e a distribuição nos papéis prontos ficam na Spec.
