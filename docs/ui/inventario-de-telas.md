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
| /painel | Painel autenticado | Início e priorização | `Shell` + `PaginaDoPainel` + atalhos por capacidade | carregamento da sessão; redirecionamento para 2FA; conteúdo | grade fluida e largura limitada pelo componente de página | Desvio | A tela inicial apresenta atalhos, mas não o dashboard com KPIs, prioridades, avisos e destinos aprovado na spec. | T-09 |
| /painel/acessos | Painel autenticado | Gestão de acessos | `Shell` + composição local de convite e acessos | carregamento; erro; sucesso; lista vazia; conteúdo | largura local de 960 px e padding fixo | Desvio | Usa `Box component="main"` e espaçamento local em vez da composição única de página e ações. | T-11 |
| /painel/auditoria | Painel autenticado | Consulta de auditoria | `Shell` + `FiltrosNaUrl` + `TabelaDeRegistros` + detalhe em camadas | sem permissão; carregamento; erro recuperável; vazio; conteúdo | tabela vira cartões abaixo de 900 px; contêiner local de 1400 px | Parcial | Filtros e listagem são compartilhados, mas o cabeçalho, largura e padding ainda são definidos por `Box component="main"` local. | T-11 |
| /painel/avisos | Painel autenticado | Caixa e preferências de avisos | `Shell` + `PaginaDoPainel` + estados e preferências | carregamento; erro; vazio; sucesso; conteúdo; ação indisponível | página média; seções com padding responsivo | Parcial | A página usa a moldura atual, mas ações, seções e linguagem ainda precisam ser verificadas contra os novos contratos compartilhados. | T-11 |
| /painel/configuracao | Painel autenticado | Configuração da organização | `Shell` + `PaginaDoPainel` + abas e formulários | carregamento; erro; vazio; sucesso; conteúdo | página média; abas com rolagem contida | Parcial | A composição atual ainda não foi migrada e certificada para o contrato único de cabeçalho, ações, seções e formulários. | T-10 |
| /painel/dois-fatores | Identidade sem shell | Cadastro de segundo fator | composição local estreita + formulário + códigos de recuperação | formulário; validação; envio; erro; sucesso | largura de 480 px e padding fixo | Desvio | Não usa uma composição compartilhada de página de identidade e mantém largura e padding definidos localmente. | T-12 |
| /painel/galeria | Catálogo de desenvolvimento | Referência executável do UI Standard | rota isolada, carregada somente em `DEV`, com exemplos dos componentes públicos | exemplos interativos e estados documentados | exemplos devem demonstrar reflow dos componentes | Parcial | O catálogo atual não demonstra ainda os contratos de página, ações, filtros, listagens e KPIs que serão criados nesta spec. | T-02 a T-05 |
| /painel/login | Identidade sem shell | Entrar e recuperar acesso | `Tela` de Identidade + etapas de autenticação | formulário; validação; envio; erro; recuperação; 2FA; sucesso | cartão centralizado pela composição de Identidade | Parcial | A jornada é própria da superfície, mas ainda precisa ser certificada com os tokens, espaçamentos, ações e estados comuns desta spec. | T-12 |
| /painel/papeis | Painel autenticado | Gestão de papéis e capacidades | `Shell` + composição local de formulário e lista | carregamento; erro; sucesso; vazio; conteúdo | largura local de 960 px e padding fixo | Desvio | Usa `Box component="main"` e ações locais em vez da composição única de página, cabeçalho e grupos de ações. | T-11 |
| /painel/pessoas | Painel autenticado | Listagem de pessoas | `Shell` + `PaginaDoPainel` + filtros + tabela responsiva | carregamento; erro; vazio; conteúdo; seleção | tabela em desktop e cartões abaixo de 900 px | Parcial | A tela usa os primitivos atuais, mas filtros, textos de ações e listagem ainda precisam migrar para os contratos definitivos da spec. | T-10 |
| /painel/pessoas/$uuid | Painel autenticado | Ficha da pessoa | `Shell` + `PaginaDoPainel` + resumo e abas | carregamento; erro; conteúdo; ação indisponível | conteúdo flexível; abas com rolagem contida | Parcial | Cabeçalho, ações e seções da ficha ainda não foram certificados no novo contrato de composição. | T-10 |
| /painel/pessoas/acompanhamentos | Painel autenticado | Datas e acompanhamentos | `Shell` + `PaginaDoPainel` + filtros + resultados | carregamento; erro; vazio; conteúdo | página larga; resultados precisam manter reflow sem rolagem da página | Parcial | Filtros, listagem e vocabulário de ações ainda precisam migrar para os contratos definitivos. | T-10 |
| /painel/pessoas/busca | Painel autenticado | Busca e vínculo de conta | `Shell` + `PaginaDoPainel` + formulário e resultados | formulário; envio; erro; vazio; sucesso; conteúdo | página média e conteúdo em uma coluna | Parcial | Formulário, resultados e ações ainda precisam ser certificados com espaçamento e linguagem únicos. | T-10 |
| /painel/pessoas/nova | Painel autenticado | Cadastro de pessoa | `Shell` + `PaginaDoPainel` + jornada de formulário | formulário; validação; envio; erro; sucesso | página média; campos reorganizam sem rolagem horizontal | Parcial | A jornada preserva estados, mas cabeçalho, ações e espaçamento ainda dependem da migração para o contrato definitivo. | T-10 |
| /painel/pessoas/operacoes | Painel autenticado | Duplicidades, transferências e lixeira | `Shell` + `PaginaDoPainel` + abas + cartões e confirmações | carregamento; erro; vazio; conteúdo; confirmação; sucesso | abas com rolagem contida; grades e ações quebram linha | Parcial | Listagens, prioridades e ações operacionais ainda precisam ser alinhadas aos contratos definitivos. | T-10 |
| /painel/solicitacoes | Painel autenticado | Solicitações de acesso temporário | `Shell` + composição da feature Autorização | carregamento; erro; vazio; conteúdo; aprovação; rejeição | largura local de 960 px | Desvio | A feature limita apenas o conteúdo e não adota `PaginaDoPainel` nem o cabeçalho e os grupos de ações comuns. | T-11 |
| /painel/convites/$token | Identidade sem shell | Aceitar convite | composição local estreita + formulário | carregamento; token inválido; formulário; validação; envio; erro; sucesso | largura de 480 px e padding fixo | Desvio | Os estados da jornada usam contêineres locais diferentes e não uma composição compartilhada de identidade. | T-12 |
| /painel/whatsapp | Painel autenticado | Conectar e gerenciar WhatsApp | `Shell` + `PaginaDoPainel` + passos + confirmação irreversível | conteúdo; envio externo; erro; sucesso; confirmação | página estreita; seções com padding responsivo | Parcial | A jornada usa primitivos atuais, mas ações, seções e textos ainda precisam ser certificados pelo novo contrato comum. | T-11 |

## Superfícies ainda não implementadas

Estas superfícies pertencem ao escopo de padronização da OIK-SPEC-0005, porém não possuem entrada ou rota no repositório atual. Elas não contam como telas conformes nem como rotas ausentes deste inventário.

| Superfície prevista | Situação | Evidência atual | Regra para evolução |
|---|---|---|---|
| Área web do membro | Não implementada | Nenhuma entrada ou rota visível encontrada. | Deve entrar no inventário ao ganhar a primeira rota, antes da certificação da T-13. |
| Formulários e páginas públicas | Não implementada | Nenhuma entrada ou rota visível encontrada. | Deve adotar linguagem, estados e hierarquia comuns sem reutilizar indevidamente o shell administrativo. |
| Aplicativo das lojas | Não implementada | Nenhum aplicativo Expo presente no repositório atual. | Deve seguir a semântica comum com composição nativa em React Native Paper, conforme OIK-ADR-0007. |

## Cobertura e manutenção

- **Rotas implementadas classificadas:** 18 de 18.
- **Superfícies futuras explicitamente separadas:** 3.
- A T-01 registra a linha de base; T-02 a T-05 criam os contratos compartilhados; T-09 substitui o início; T-10 a T-12 migram as telas; T-13 atualiza as situações e certifica que nenhum desvio permaneceu sem correção ou exceção aprovada.
- Qualquer nova rota literal adicionada ao roteador deve entrar nesta tabela na mesma mudança. O teste `inventarioConformidade.test.ts` impede que a rota fique sem classificação.
