# ADR-0020: Anonimato da pesquisa de clima

**Status:** Aceito — após confirmação do usuário (2026-12-07)
**Data:** 2026-12-07
**Contexto do projeto:** Oikora One — plataforma da denominação (3 igrejas, ~520 membros) que substitui o inChurch módulo a módulo, com plano de atender outras igrejas.
**Identificação:** Produto `OIK-ADR-0020` · Governança `ADR-0048`
**Fonte da verdade:** `oikora-one:docs/adr/0020-anonimato-da-pesquisa-de-clima.md`

## Contexto

O produto 0002 traz a pesquisa de clima trimestral (FR-059) com anonimato real (BR-013): resposta sem Pessoa, sem horário e sem IP, resultado só com 5+ respostas, comentários embaralhados e nada na auditoria. Ao mesmo tempo, cada membro responde uma vez por ministério, e "Quero conversar com meu líder" segue **identificado** para as pendências. O OIK-ADR-0005 audita escritas relevantes e o OIK-ADR-0010 registra logs estruturados por requisição — ambos poderiam reidentificar uma resposta pelo horário ou pelo `request_id`.

## Opções consideradas

- **A. Resposta e participação separadas** — tabela de respostas sem Pessoa nem horário; tabela de participação só com "quem já respondeu", sem ligação com a resposta.
- **B. Pessoa cifrada na resposta** — a resposta guarda a Pessoa cifrada com a chave de campos.
- **C. Formulário externo** — serviço de formulários fora do Oikora.

## Comparação

| Pilar | A. Separadas | B. Pessoa cifrada | C. Externo |
|---|---|---|---|
| Desempenho | **Ótimo** — agregação simples por ministério e igreja. | **Bom**. | **Bom** — fora do Oikora. |
| Simplicidade de manutenção | **Bom** — duas tabelas e uma regra de log. | **Bom**. | **Aceitável** — integração e conferência de quem pode responder fora do sistema. |
| Boas práticas | **Ótimo** — anonimato por construção: não existe dado que ligue resposta e Pessoa. | **Ruim** — anonimato depende de quem tem a chave; um administrador com acesso ao banco e à chave reidentifica. | **Ruim** — dado de membros em terceiro sem contrato de operador (LGPD); qualquer um com o link responde. |
| Escalabilidade | **Ótimo** | **Ótimo** | **Aceitável** |
| Observabilidade / logs | **Aceitável** — por desenho, o suporte não vê quem respondeu o quê; vê contagens e falhas. | **Bom** — rastreável, ao custo do anonimato. | **Ruim** — falhas fora do Oikora. |

## Decisão

Adotar a **opção A**.

1. **`clima_respostas`** (sob RLS): pesquisa, ministério, igreja, **data** (sem hora), respostas (escalas fechadas e nota 0–10) e comentário opcional. Sem Pessoa, conta, acesso, IP, user agent, `created_at` com hora ou identificador sequencial exposto; chave primária UUID aleatório.
2. **`clima_participacoes`** (sob RLS): pesquisa × ministério × Pessoa, só para impedir resposta dupla e medir adesão. Sem referência à resposta. A gravação das duas linhas acontece na mesma transação, e a ordem de inserção não é recuperável (sem sequência compartilhada nem horário).
3. **"Quero conversar com meu líder"** é uma terceira tabela, `clima_conversas` (Pessoa, ministério, pesquisa), criada **sem** o conteúdo da resposta, e vira item das pendências do líder (FR-052).
4. **Fora da auditoria e dos logs:** a Action de resposta não gera evento de auditoria (exceção registrada ao OIK-ADR-0005) e não loga corpo, ministério nem Pessoa — só `escalas.clima.respondida` com organização e resultado. A requisição da resposta não entra em amostragem de traces com atributos de usuário (OIK-ADR-0010).
5. **Leitura:** resultados agregados só para grupos (ministério, igreja ou geral) com 5 ou mais respostas; comentários devolvidos em ordem aleatória a cada leitura; nenhum filtro por data abaixo do período da pesquisa. O líder vê o próprio ministério, a secretaria a sua igreja, a administração o geral (§13 do produto 0002).
6. **Retenção:** respostas seguem a retenção definida para o módulo na Spec; exclusão da Pessoa (LGPD) remove participações e conversas e não toca em respostas, que não são dado pessoal.

## Justificativa

O anonimato só é confiável se não existir dado capaz de reidentificar: a opção A não guarda o vínculo, enquanto a B guarda e depende de controle de chave (**boas práticas**). Duas tabelas pequenas e uma exceção explícita à auditoria são o menor custo para isso (**simplicidade**). Agregação por grupo é trivial no volume de ~520 membros (**desempenho**, **escalabilidade**). O suporte perde a visão individual por desenho, mas mantém contagens, adesão e falhas (**observabilidade** — trade-off aceito).

## Consequências

**Positivas:**
- Membros podem responder com franqueza: nem administrador nem suporte ligam resposta a pessoa.
- Respostas não são dado pessoal, o que simplifica LGPD e retenção.

**Negativas / trade-offs aceitos:**
- Uma resposta enviada não pode ser corrigida nem apagada individualmente.
- Diagnóstico de "respondi e não apareceu" fica limitado à participação registrada e às contagens.
- Exceção à regra de auditoria de escrita precisa ser conhecida pelo teste de arquitetura das declarações de segurança.

## Observabilidade — o que precisa ser instrumentado

- **Eventos a logar:** `escalas.clima.aberta|encerrada` (pesquisa, organização, contagens), `escalas.clima.respondida` (organização, resultado; sem ministério nem Pessoa), `escalas.clima.conversa_pedida` (ministério, sem resposta).
- **Métricas a expor:** adesão por pesquisa e igreja (participações ÷ membros elegíveis); grupos abaixo do mínimo de 5.
- **Alertas a configurar:** falha da abertura automática trimestral; erro de gravação na resposta acima do normal durante a pesquisa aberta.
- **Cenário de incidente validado:** um membro diz que respondeu e o sistema pede de novo. O plantão confere `clima_participacoes` para a Pessoa e o ministério (existe ou não) e a taxa de erro de `escalas.clima.respondida` no período, sem ver nenhuma resposta.

## Lacunas conhecidas

- Prazo de retenção das respostas de clima não foi informado; a Spec propõe e o usuário confirma.
