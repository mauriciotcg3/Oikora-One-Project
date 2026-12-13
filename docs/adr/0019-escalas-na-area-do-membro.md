# ADR-0019: Escala e painel do líder na área do membro (web), sem Web Push

**Status:** Aceito — após confirmação do usuário (2026-12-07)
**Data:** 2026-12-07
**Contexto do projeto:** Oikora One — plataforma da denominação (3 igrejas, ~520 membros) que substitui o inChurch módulo a módulo, com plano de atender outras igrejas.
**Identificação:** Produto `OIK-ADR-0019` · Governança `ADR-0047`
**Fonte da verdade:** `oikora-one:docs/adr/0019-escalas-na-area-do-membro.md`

## Contexto

O produto 0002 exige que o membro veja e responda às escalas **somente com conta** (BR-009) e que o líder, sendo membro, monte a escala na própria conta (§5, OIK-ADR-0017). Hoje só existe a entrada `painel` do `web/`; a entrada `membro` foi decidida no OIK-ADR-0006 (SPA com duas entradas, sem PWA nem offline) mas não construída, e o auto-cadastro com pedido de vínculo (OIK-ADR-0003 §6) também não. O app nas lojas (OIK-ADR-0007) depende de contas Apple e Google ainda não criadas. O push foi decidido só para o app, pelo Expo (OIK-ADR-0008 §8). O Escala atual usava Web Push em PWA.

## Opções consideradas

- **A. Entrada web `membro` primeiro, sem Web Push** — opção "Escala" e painel do líder na área do membro web; avisos por WhatsApp, e-mail e caixa de avisos; push quando o app chegar, sobre a mesma API.
- **B. Entrada web `membro` com Web Push** — igual a A, com push no navegador (VAPID) como segundo provedor.
- **C. App primeiro** — telas só no app Expo.

## Comparação

| Pilar | A. Web, sem Web Push | B. Web com Web Push | C. App primeiro |
|---|---|---|---|
| Desempenho | **Bom** — SPA leve por entrada, celular primeiro; orçamento de tamanho no CI. | **Bom** — idem, mais um service worker. | **Ótimo** — nativo. |
| Simplicidade de manutenção | **Ótimo** — usa decisões já tomadas (OIK-ADR-0006, 0008); nenhum provedor novo. | **Aceitável** — segundo provedor de push, chaves VAPID, service worker que o OIK-ADR-0006 excluiu. | **Ruim** — bloqueado por contas de loja; telas e build nativos antes de existir a base web. |
| Boas práticas | **Bom** — sessão Sanctum SPA da área do membro (30 dias, OIK-ADR-0003 §9); API única para web e app. | **Aceitável** — contradiz "sem PWA" do OIK-ADR-0006; no iPhone só funciona instalado na tela inicial. | **Bom** — segue o OIK-ADR-0007. |
| Escalabilidade | **Ótimo** — o app consome as mesmas rotas depois (OIK-ADR-0007 §1). | **Bom**. | **Bom**. |
| Observabilidade / logs | **Bom** — avisos já rastreados por `envios` (OIK-ADR-0008). | **Aceitável** — falhas de Web Push variam por navegador. | **Bom** — telemetria do app. |

## Decisão

Adotar a **opção A**.

1. **Base da área do membro (pré-requisito, na OIK-SPEC-0006; a OIK-SPEC-0002 da área do membro constrói sobre ela):** raiz `web/src/app/membro` (roteador, providers, Error Boundary, tema por organização — OIK-ADR-0006 §7), login e criação de conta (OIK-ADR-0003 §4), auto-cadastro com **pedido de vínculo à igreja** e a decisão da secretaria no painel (ligar a Pessoa existente, criar ou recusar — OIK-ADR-0003 §6). É o caminho pelo qual "os membros criam a conta vinculada à sua igreja" (produto 0002 §4).
2. **Rotas do membro:** grupo `/api/v1/membro/*` com sessão, organização ativa e um ator "membro" = Pessoa ligada ao acesso (sem exigir atribuição de papel nem elevação). Rotas de escalas: `/api/v1/membro/escalas/*` (opção "Escala") e `/api/v1/membro/lideranca/*` (painel do líder, autorizado pelo Contract `LiderancaDeMinisterio`, OIK-ADR-0017). Nenhuma rota do grupo `painel` é reutilizada pelo líder. As rotas aceitam também o token do app quando ele existir (OIK-ADR-0003 §10).
3. **Telas:** `web/src/features/Escalas/` com duas superfícies na entrada `membro` — "Escala" (todos os membros) e "Liderança" (só com capacidade, lida do `/me` ampliado com `lideranca: { ministerios_liderados, ministerios_que_monta }`). Celular primeiro (NFR-001 do produto 0002). Telas da secretaria (ministérios, cargos, cultos) ficam na entrada `painel`.
4. **Avisos sem Web Push:** os tipos novos de aviso do módulo Escalas usam a caixa de saída do OIK-ADR-0008 (WhatsApp da organização, e-mail, caixa de avisos na área do membro). O canal push passa a valer automaticamente quando o app registrar dispositivos (OIK-ADR-0008 §8), sem mudança no módulo Escalas.
5. **Sem links sem senha:** nenhum link público de escala; links compartilhados (mensagem do grupo, convites de troca) apontam para rotas da área do membro, que levam ao login e voltam ao destino.
6. **Mensagem do grupo e QR:** a mensagem pronta para o WhatsApp é montada no navegador e aberta por link de compartilhamento (sem API); o QR do check-in aponta para uma rota autenticada da área do membro com o token da igreja, e a presença é gravada pela API com a Pessoa da sessão.

## Justificativa

A opção A entrega a escala aos membros sem esperar contas de loja e sem decisão nova: entrada `membro`, sessão SPA e avisos multicanal já estão decididos (**simplicidade**, **boas práticas**). O WhatsApp — canal que a igreja já usa e que a OIK-SPEC-0001 já integra — cobre o aviso de escala enquanto o app não existe; Web Push exigiria um segundo provedor e contrariaria o OIK-ADR-0006 para ganho limitado no iPhone. Como a API é a mesma, o app herda tudo (**escalabilidade**). O rastreio de avisos por `envios` já existe (**observabilidade**). O SPA leve com orçamento de tamanho atende Android simples (**desempenho**).

## Consequências

**Positivas:**
- A área do membro nasce com a opção "Escala", o painel do líder e o auto-cadastro, base também para os demais módulos.
- O app reaproveita as rotas `/membro/*` sem retrabalho.

**Negativas / trade-offs aceitos:**
- Sem push até o app: avisos dependem de WhatsApp/e-mail, com custo de mensageria e limite mensal (T-20 da OIK-SPEC-0001).
- A OIK-SPEC-0006 cresce com a base da área do membro e o pedido de vínculo, que eram do produto 0001.
- O lembrete "ative as notificações" do Escala vira "crie sua conta / confirme seu WhatsApp" (alcance, FR-057).

## Observabilidade — o que precisa ser instrumentado

- **Eventos a logar:** `membro.vinculo_pedido|aprovado|recusado`, `escalas.resposta` (confirmou/recusou, sem observação), `escalas.checkin` (igreja, culto, resultado), rotas `/membro/*` com `X-Cliente: membro@<build>`; avisos pelos eventos do OIK-ADR-0008.
- **Métricas a expor:** membros que servem com conta e sem conta, por ministério; taxa de confirmação; avisos de escala por canal e falhas; pedidos de vínculo pendentes por igreja.
- **Alertas a configurar:** pedidos de vínculo pendentes há mais de 7 dias numa igreja; queda brusca de entregas de WhatsApp de avisos de escala.
- **Cenário de incidente validado:** às 3h de domingo, uma voluntária diz que não recebeu a escala. O plantão busca o aviso `servico.escala_publicada` pela Pessoa: `envios` mostra WhatsApp `falhou_definitivo` (número sem WhatsApp) e reenvio por e-mail entregue; a resposta é ver o e-mail ou entrar na área do membro.

## Lacunas conhecidas

- Telas de ficha e campos configuráveis da área do membro (FR-020–022 do produto 0001) não entram aqui; só a base, a conta e o vínculo.
- Integração com Google Agenda e Agenda do iPhone fica para depois (produto 0002, OPEN-002).
