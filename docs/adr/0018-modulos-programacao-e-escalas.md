# ADR-0018: Módulos Programação e Escalas

**Status:** Aceito — após confirmação do usuário (2026-12-07)
**Data:** 2026-12-07
**Contexto do projeto:** Oikora One — plataforma da denominação (3 igrejas, ~520 membros) que substitui o inChurch módulo a módulo, com plano de atender outras igrejas.
**Identificação:** Produto `OIK-ADR-0018` · Governança `ADR-0046`
**Fonte da verdade:** `oikora-one:docs/adr/0018-modulos-programacao-e-escalas.md`

## Contexto

O produto 0002 precisa de uma agenda de cultos (FR-013–016: cultos, programação fixa, dias sem culto, feriados) e de todo o domínio de escalas (ministérios, cargos, funções, membros, escalas, trocas, presença, pesquisas, relatórios). O produto 0001 (BR-014) e a análise (`docs/analise/`, fase "Células e programação") apontam que Eventos e Kids também dependem de uma agenda única com recorrência. A API organiza o código em módulos (`api/app/Modules/<Modulo>`) com fronteira verificada pelo Deptrac e comunicação só por Contracts (MOD-002, OIK-SPEC-0001 T-02).

## Opções consideradas

- **A. Um módulo `Escalas`** — cultos, ministérios e escalas juntos.
- **B. `Programacao` + `Escalas`** — agenda de cultos num módulo próprio; ministérios, cargos, funções, membros e escalas no módulo `Escalas`.
- **C. Três módulos** — `Programacao`, `Ministerios` (estrutura, cargos, organograma) e `Escalas`.

## Comparação

| Pilar | A. Um módulo | B. Programação + Escalas | C. Três módulos |
|---|---|---|---|
| Desempenho | **Ótimo** — consultas diretas entre cultos e escalas. | **Bom** — o motor de conflitos lê cultos por um Contract de leitura em lote (um pedido por mês). | **Aceitável** — o motor de sugestão cruza membros, funções e escalas por dois Contracts. |
| Simplicidade de manutenção | **Bom** agora; **Ruim** quando Eventos e Kids precisarem de cultos e passarem a depender de Escalas. | **Bom** — uma fronteira estável (o culto); o resto do domínio, muito acoplado, fica junto. | **Aceitável** — ministério e escala mudam juntos; cada mudança atravessa uma fronteira a mais. |
| Boas práticas | **Aceitável** — mistura agenda da igreja com uma das suas consumidoras. | **Ótimo** — cada módulo tem um motivo para mudar; dependência num só sentido (Escalas → Programação). | **Bom** — fronteiras corretas, mas finas demais para o acoplamento real. |
| Escalabilidade | **Ruim** — Eventos/Kids herdam o módulo de escalas. | **Ótimo** — Eventos e Kids consomem `Programacao` sem conhecer Escalas. | **Ótimo**. |
| Observabilidade / logs | **Bom** — um namespace de eventos. | **Bom** — eventos `programacao.*` e `escalas.*` com o mesmo `request_id`. | **Bom** — três namespaces. |

## Decisão

Adotar a **opção B**.

1. **`api/app/Modules/Programacao`:** cultos/eventos da igreja (tipo, data, início, fim, recado), programação fixa e geração de cultos, dias sem culto, feriados nacionais (cálculo local, sem serviço externo). Contract `Programacao\Contracts\Cultos`: leitura por igreja e período, em lote, e eventos de domínio `CultoCancelado` e `CultoAlterado` publicados após o commit para o módulo Escalas reagir (avisar escalados, recalcular conflitos).
2. **`api/app/Modules/Escalas`:** ministérios e hierarquia, cargos e liderança (OIK-ADR-0017), funções, membros do ministério e funções que sabem, regras de serviço, equipes, escalas e itens, indisponibilidades, substituições, trocas, vagas, escala aberta, inscrições "Quero servir", pesquisas de disponibilidade e de clima (OIK-ADR-0020), piloto, pendências, relatórios, dashboard e avisos do ministério.
3. **Dependências permitidas:** `Escalas` → `Programacao`, `Pessoas` (`ContatosDaPessoa`, dados de exibição, aniversário/consentimento), `Organizacao` (igrejas, fuso), `Avisos` (`Avisos::registrar`, novos tipos), `Auditoria`, `Autorizacao` (`AlcanceAtual` para a secretaria). `Programacao` não conhece `Escalas`. Deptrac recebe as duas camadas novas.
4. **Frontend (OIK-ADR-0006):** `web/src/features/Programacao/` e `web/src/features/Escalas/`, com Public API em `index.ts`; telas da secretaria na entrada `painel`, telas do membro e do líder na entrada `membro` (OIK-ADR-0019).
5. **Rotinas por data** (programação do mês seguinte, piloto, cobrança, véspera, dia 1º, segunda-feira, clima trimestral) rodam pelo agendador existente, distribuídas por organização com contexto de RLS e no fuso da organização, como a purga diária da OIK-SPEC-0001 (OIK-ADR-0008).

## Justificativa

A agenda de cultos é o único pedaço deste domínio com consumidores futuros fora das escalas (Eventos e Kids, BR-014 do produto 0001); separá-la agora custa um Contract de leitura e evita que esses módulos dependam de Escalas (**escalabilidade**, **boas práticas**). Ministérios, cargos, funções e escalas mudam juntos — o motor de sugestão lê os quatro na mesma consulta —, então separá-los (opção C) só acrescentaria fronteira sem ganho (**simplicidade**, **desempenho**). Eventos de domínio com `request_id` mantêm o rastreio de um cancelamento de culto até os avisos (**observabilidade**).

## Consequências

**Positivas:**
- Eventos e Kids reaproveitam cultos e programação fixa sem conhecer escalas.
- O domínio de escalas, muito acoplado, fica num lugar só.

**Negativas / trade-offs aceitos:**
- `Escalas` é um módulo grande; a Spec organiza subpastas por assunto (estrutura, montagem, resposta, acompanhamento).
- O motor de conflitos depende de leitura em lote de cultos por Contract, e não de JOIN direto.

## Observabilidade — o que precisa ser instrumentado

- **Eventos a logar:** `programacao.culto_criado|alterado|cancelado`, `programacao.geracao_mensal` (igreja, mês, criados, pulados por dia bloqueado), `escalas.publicada`, `escalas.reagiu_cancelamento` (culto, escalas afetadas, avisos registrados), rotinas agendadas com início, fim e contagem por organização.
- **Métricas a expor:** cultos gerados por mês e igreja; duração das rotinas agendadas por organização; escalas publicadas por ministério.
- **Alertas a configurar:** rotina mensal de programação que não rodou no dia configurado; falha da reação a cultos cancelados.
- **Cenário de incidente validado:** um líder diz que o culto de quarta sumiu. O plantão busca `programacao.culto_cancelado` pela igreja e data e encontra o cancelamento por dia sem culto, com autor; `escalas.reagiu_cancelamento` mostra os avisos registrados aos escalados.

## Lacunas conhecidas

- Eventos com inscrição, ingresso e check-in (análise, seção Programação) ficam para o documento de produto de Eventos; este ADR só cria a base de cultos.
