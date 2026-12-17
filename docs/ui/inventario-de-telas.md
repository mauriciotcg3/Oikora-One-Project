# Inventário de telas e conformidade

Linha de base da OIK-SPEC-0005, levantada em 6 de dezembro de 2026 a partir das entradas Vite e de `web/src/app/painel/roteador.tsx`. O inventário registra somente superfícies observáveis no código atual. Uma rota parametrizada representa todas as ocorrências da mesma composição.

## Como interpretar

- **Conforme:** atende ao contrato disponível hoje e não possui correção aberta nesta spec.
- **Parcial:** já usa parte do Oikora UI Standard, mas ainda depende de um contrato ou de uma migração prevista na OIK-SPEC-0005.
- **Desvio:** diverge objetivamente do padrão atual ou do comportamento aprovado para a superfície.
- **Estados:** estados visíveis que a composição precisa preservar na migração; não significa que todos aparecem ao mesmo tempo.
- **Responsividade:** comportamento observável ou exigido para a composição atual. A certificação final ocorre na T-13.

## Rotas atuais

| Rota | Superfície | Jornada | Composição | Estados | Responsividade | Situação | Desvio | Destino |
|---|---|---|---|---|---|---|---|---|
| /painel | Painel autenticado | Início e priorização | `Shell` + `PaginaDoPainel` + dashboard operacional | carregamento da sessão; redirecionamento para 2FA; falha isolada; conteúdo | grade fluida e largura limitada pelo componente de página | Conforme | — | — |
| /painel/acessos | Painel autenticado | Gestão de acessos | `Shell` + `PaginaDoPainel` + convite e acessos | carregamento; erro; sucesso; lista vazia; conteúdo | página média; ações e conteúdo quebram linha | Conforme | — | — |
| /painel/auditoria | Painel autenticado | Consulta de auditoria | `Shell` + `PaginaDoPainel` + `FiltrosNaUrl` + `TabelaDeRegistros` + detalhe em camadas | sem permissão; carregamento; erro recuperável; vazio; conteúdo | página larga; tabela vira cartões abaixo de 900 px | Conforme | — | — |
| /painel/avisos | Painel autenticado | Caixa e preferências de avisos | `Shell` + `PaginaDoPainel` + estados e preferências | carregamento; erro; vazio; sucesso; conteúdo; ação indisponível | página média; seções com padding responsivo | Conforme | — | — |
| /painel/configuracao | Painel autenticado | Configuração da organização | `Shell` + `PaginaDoPainel` + abas e formulários | carregamento; erro; vazio; sucesso; conteúdo | página média; abas com rolagem contida | Conforme | — | — |
| /painel/dois-fatores | Identidade sem shell | Cadastro de segundo fator | `PaginaDeIdentidade` + formulário + códigos de recuperação | formulário; validação; envio; erro; sucesso | página estreita com padding responsivo | Conforme | — | — |
| /painel/galeria | Catálogo de desenvolvimento | Referência executável do UI Standard | rota isolada, carregada somente em `DEV`, com exemplos dos componentes públicos | exemplos interativos e estados documentados | exemplos demonstram reflow dos componentes | Conforme | — | — |
| /painel/login | Identidade sem shell | Entrar e recuperar acesso | `LayoutLogin` + `Tela` de Identidade + etapas de autenticação | formulário; validação; envio; erro; recuperação; 2FA; sucesso | composição responsiva de Identidade | Conforme | — | — |
| /painel/papeis | Painel autenticado | Gestão de papéis e capacidades | `Shell` + `PaginaDoPainel` + formulário e lista | carregamento; erro; sucesso; vazio; conteúdo | página média; ação principal quebra linha | Conforme | — | — |
| /painel/pessoas | Painel autenticado | Listagem de pessoas | `Shell` + `PaginaDoPainel` + `FiltrosNaUrl` + `TabelaDeRegistros` | carregamento; erro; vazio; conteúdo; seleção | tabela em desktop e cartões abaixo de 900 px | Conforme | — | — |
| /painel/pessoas/$uuid | Painel autenticado | Ficha da pessoa | `Shell` + `PaginaDoPainel` + resumo e abas | carregamento; erro; conteúdo; ação indisponível | conteúdo flexível; abas com rolagem contida | Conforme | — | — |
| /painel/pessoas/acompanhamentos | Painel autenticado | Datas e acompanhamentos | `Shell` + `PaginaDoPainel` + filtros + resultados | carregamento; erro; vazio; conteúdo | página larga; resultados mantêm reflow sem rolagem da página | Conforme | — | — |
| /painel/pessoas/busca | Painel autenticado | Busca e vínculo de conta | `Shell` + `PaginaDoPainel` + formulário e resultados | formulário; envio; erro; vazio; sucesso; conteúdo | página média e conteúdo em uma coluna | Conforme | — | — |
| /painel/pessoas/nova | Painel autenticado | Cadastro de pessoa | `Shell` + `PaginaDoPainel` + jornada de formulário | formulário; validação; envio; erro; sucesso | página média; campos reorganizam sem rolagem horizontal | Conforme | — | — |
| /painel/pessoas/operacoes | Painel autenticado | Duplicidades, transferências e lixeira | `Shell` + `PaginaDoPainel` + abas + cartões e confirmações | carregamento; erro; vazio; conteúdo; confirmação; sucesso | abas com rolagem contida; grades e ações quebram linha | Conforme | — | — |
| /painel/solicitacoes | Painel autenticado | Solicitações de acesso temporário | `Shell` + `PaginaDoPainel` + composição da feature Autorização | carregamento; erro; vazio; conteúdo; aprovação; rejeição | página média e conteúdo fluido | Conforme | — | — |
| /painel/convites/$token | Identidade sem shell | Aceitar convite | `PaginaDeIdentidade` + `Tela` + formulário | carregamento; token inválido; formulário; validação; envio; erro; sucesso | página estreita com padding responsivo | Conforme | — | — |
| /painel/whatsapp | Painel autenticado | Conectar e gerenciar WhatsApp | `Shell` + `PaginaDoPainel` + passos + confirmação irreversível | conteúdo; envio externo; erro; sucesso; confirmação | página estreita; seções com padding responsivo | Conforme | — | — |

As evidências da migração estão registradas em `docs/spec/0005-padronizacao-completa-do-frontend/evidencias/`: T-09 cobre o início; T-10, Pessoas e Organização; T-11, Avisos, Autorização e Auditoria; e T-12, Identidade, shell e superfícies restantes.

## Área web do membro

Entrada `membro` (OIK-ADR-0019), servida sob `/membro` a partir de `web/src/app/membro/roteador.tsx`. As telas da feature Escalas entram pelos arquivos em `web/src/features/Escalas/rotas/` e ganham linha aqui na mesma mudança.

| Rota | Superfície | Jornada | Composição | Estados | Responsividade | Situação | Desvio | Destino |
|---|---|---|---|---|---|---|---|---|
| /membro | Área do membro autenticada | Início; pedido de vínculo quando a conta não tem igreja; escolha quando tem mais de uma | `AreaDoMembro` + `Inicio` ou `PaginaPedidoVinculo` | carregamento; erro recuperável; sem vínculo; aguardando a secretaria; recusado; busca vazia; validação; envio; conteúdo | celular primeiro; coluna única; navegação fixa embaixo | Conforme | — | — |
| /membro/login | Identidade sem shell | Entrar, com volta ao endereço pedido | `PaginaLogin`, a mesma do painel, com a opção de criar conta | formulário; validação; envio; erro; recuperação; 2FA; sucesso | composição responsiva de Identidade | Conforme | — | — |
| /membro/criar-conta | Identidade sem shell | Criar conta sem convite e confirmar o contato | `LayoutLogin` + `PaginaCriarConta` + `FormularioCodigo` | formulário; validação; envio; recusa; confirmação do contato; adiada | composição responsiva de Identidade | Conforme | — | — |
| /membro/$ | Área do membro autenticada | Endereço desconhecido | `AreaDoMembro` + `PaginaNaoEncontrada` | conteúdo | coluna única | Conforme | — | — |

## Superfícies ainda não implementadas

Estas superfícies pertencem ao escopo de padronização da OIK-SPEC-0005, porém não possuem entrada ou rota no repositório atual. Elas não contam como telas conformes nem como rotas ausentes deste inventário.

| Superfície prevista | Situação | Evidência atual | Regra para evolução |
|---|---|---|---|
| Formulários e páginas públicas | Não implementada | Nenhuma entrada ou rota visível encontrada. | Deve adotar linguagem, estados e hierarquia comuns sem reutilizar indevidamente o shell administrativo. |
| Aplicativo das lojas | Não implementada | Nenhum aplicativo Expo presente no repositório atual. | Deve seguir a semântica comum com composição nativa em React Native Paper, conforme OIK-ADR-0007. |

## Cobertura e manutenção

- **Rotas implementadas classificadas:** 18 de 18.
- **Superfícies futuras explicitamente separadas:** 2.
- **Área web do membro:** 4 rotas, classificadas em tabela própria desde a OIK-SPEC-0006 T-11.
- **Certificação global:** 18 de 18 rotas conformes, sem desvio aberto nem exceção aprovada, em 7 de dezembro de 2026.
- A T-01 registra a linha de base; T-02 a T-05 criam os contratos compartilhados; T-09 substitui o início; T-10 a T-12 migram as telas; T-13 certifica que nenhum desvio permaneceu sem correção ou exceção aprovada.
- Qualquer nova rota literal adicionada ao roteador deve entrar nesta tabela na mesma mudança. O teste `inventarioConformidade.test.ts` impede que a rota fique sem classificação.

## Gate para novas superfícies

O teste `conformidadeGlobal.test.tsx` impede a certificação quando uma rota atual não está conforme, quando uma composição canônica deixa de ser registrada, quando o vocabulário de filtros diverge ou quando a documentação deixa de corresponder à Public API e aos exemplos verificáveis.

Formulários e páginas públicas e aplicativo das lojas continuam como superfícies futuras não implementadas. A primeira rota ou entrada de qualquer uma delas deve, na mesma mudança, entrar no inventário, adotar o contrato da plataforma aplicável e acrescentar sua evidência ao gate; este registro não as apresenta como entregues.
