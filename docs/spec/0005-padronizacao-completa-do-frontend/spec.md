# OIK-SPEC-0005: Padronização completa do frontend

**Status:** Aprovada pelo usuário
**Data:** 2026-12-06
**Fontes usadas:** `docs/product/0001-fundacao-e-pessoas.md` (especialmente FR-008, FR-014, FR-016, FR-022, FR-024, FR-031, FR-033, FR-034, FR-036, FR-037, BR-012 e NFR-004 a NFR-008); OIK-ADR-0001; OIK-ADR-0003 a OIK-ADR-0007; OIK-ADR-0010; OIK-ADR-0014; OIK-ADR-0016; respostas do usuário nesta conversa (citadas como `U-NN`, lista abaixo).

### Respostas do usuário (2026-12-06)

| ID | Resposta |
|---|---|
| U-01 | O frontend precisa corrigir desalinhamentos e ausência de padrão em espaçamentos, filtros, menus, listagens e textos de botões. |
| U-02 | A experiência deve ser simples, intuitiva, operacional e fantástica para o usuário. |
| U-03 | O produto `omniplus-next` pode ser usado para compreender padrões de composição, sem copiar decisões incompatíveis com o Oikora e sem inventar requisitos. |
| U-04 | A padronização deve abranger todo o sistema, que deve ficar completamente padronizado. |
| U-05 | A spec deve incluir as informações necessárias para que as telas apresentem KPIs. |
| U-06 | A tela inicial do painel deve ser o primeiro dashboard do sistema, com KPIs de pendências, avisos e informações que ajudem os administradores a tomar decisões. |

## Objetivo

Tornar toda interface do Oikora previsível, coerente e fácil de operar, eliminando variações sem justificativa entre telas que executam a mesma função. O padrão deve cobrir todos os canais visuais do produto e permitir que uma pessoa reconheça a hierarquia, encontre a próxima ação, aplique filtros, leia listagens, preencha formulários e se recupere de erros sem precisar aprender uma convenção diferente em cada tela. A tela inicial do painel deve transformar pendências, avisos e informações confiáveis em decisões e acessos diretos ao trabalho prioritário do administrador. A padronização deve preservar a stack e as decisões arquiteturais já aceitas, cumprir WCAG 2.2 AA e usar detalhes técnicos somente quando forem necessários. Fonte: U-01, U-02, U-04, U-05, U-06; BR-012; NFR-004 a NFR-008; OIK-ADR-0014.

## Escopo (o que será construído)

- Um padrão único de experiência para todas as superfícies do sistema: painel administrativo, autenticação e recuperação de acesso, área web do membro, formulários e páginas públicas, estados de sistema e aplicativo das lojas. A expressão visual respeita os componentes nativos de cada plataforma, mas linguagem, hierarquia, estados e significado das ações permanecem coerentes. Fonte: U-04; NFR-005; OIK-ADR-0001; OIK-ADR-0006; OIK-ADR-0007.
- A substituição da tela inicial do painel por um dashboard operacional, personalizado pelo alcance e pelas permissões devolvidas pelo servidor. Ele deve apresentar primeiro o que exige atenção, depois o que ajuda a decidir e, por último, informações de acompanhamento, sem expor recursos ou números que a pessoa não possa consultar. Fonte: U-05; U-06; OIK-ADR-0004; OIK-ADR-0006; OIK-ADR-0014.
- O primeiro catálogo de KPIs do sistema, limitado a definições já sustentadas pelo produto: contagem oficial de pessoas ativas por vínculo e igreja; pendências de vínculo de conta, alterações cadastrais, transferências, revisão de formulários públicos, pedidos de exclusão e suspeitas de duplicidade; fichas incompletas; avisos não lidos e alertas operacionais existentes; aniversários, batismos e casamentos próximos. Cada indicador só aparece quando a capacidade correspondente estiver disponível e autorizada. Fonte: U-05; U-06; FR-008; FR-016; FR-022; FR-024; FR-031; FR-033; FR-034; FR-036; BR-012; OIK-ADR-0004.
- Um contrato visual e semântico para KPIs: título compreensível, valor, critério de contagem, alcance, período ou instante de referência quando aplicável, estado de atualização e ação direta para a fila ou visão que explica o número. Indicadores não podem ser apenas decorativos nem apresentar um total sem dizer o que ele mede. Fonte: U-02; U-05; U-06; BR-012; NFR-007; OIK-ADR-0014.
- Uma área de prioridades no dashboard que reúna as pendências acionáveis do usuário, mostre o total e a divisão por tipo e conduza à lista já filtrada. A ordem deve priorizar bloqueios, riscos e itens que aguardam decisão antes de informações meramente descritivas. Fonte: U-06; FR-016; FR-022; FR-024; FR-031; NFR-007.
- Uma área de avisos no dashboard que diferencie aviso informativo de alerta que requer ação, identifique itens não lidos e leve ao aviso ou contexto correspondente. Fonte: U-06; FR-036; NFR-007; OIK-ADR-0014.
- Um inventário verificável de todas as rotas e telas visíveis ao usuário, com classificação por superfície, jornada, composição adotada, componentes compartilhados utilizados e eventual desvio a corrigir. Nenhuma tela pode ficar fora da avaliação. Fonte: U-04; OIK-ADR-0014.
- Um catálogo operacional do Oikora UI Standard, sobre os primitivos já aceitos: MUI no web e React Native Paper no aplicativo. O catálogo deve definir componentes, variantes permitidas, estados, comportamento responsivo, acessibilidade e exemplos aprovados, sem introduzir template administrativo ou nova biblioteca estrutural. Fonte: OIK-ADR-0006; OIK-ADR-0007; OIK-ADR-0014.
- Uma escala única de tokens para espaçamento, dimensões recorrentes, tipografia, cores, bordas, raios, elevação, foco e movimento. Padding, margem, gap, cor e estilo tipográfico de tela não podem ser escolhidos isoladamente quando houver token aplicável. Fonte: U-01; OIK-ADR-0014.
- Composições padronizadas para página, cabeçalho, título, descrição, ações principais e secundárias, seções, cartões, diálogos, abas, painéis laterais e conteúdo de largura limitada ou fluida. Telas equivalentes devem iniciar, alinhar e espaçar seus conteúdos de forma equivalente. Fonte: U-01; U-04; NFR-007; OIK-ADR-0014.
- Navegação padronizada para menus globais, menus contextuais, abas, breadcrumbs quando necessários, seleção ativa, grupos, recolhimento e comportamento em diferentes larguras. A localização atual e as opções disponíveis devem ser identificáveis por texto e não somente por cor ou ícone. Fonte: U-01; NFR-006; NFR-007; OIK-ADR-0004; OIK-ADR-0014.
- Vocabulário único de interface em português do Brasil. Rótulos de botão devem usar caixa de frase, começar pela ação e indicar seu efeito ou objeto quando necessário. A mesma ação deve manter o mesmo nome e nome acessível em todas as telas; ações diferentes não devem receber rótulos artificialmente iguais. Fonte: U-01; NFR-004; NFR-006; NFR-007; OIK-ADR-0014.
- Hierarquia padronizada de ações: uma ação principal identificável por contexto; ações secundárias com menor ênfase; ações destrutivas visual e semanticamente diferenciadas, protegidas pela confirmação prevista; ações indisponíveis acompanhadas de motivo quando isso ajudar a pessoa a prosseguir. Fonte: U-02; NFR-007; OIK-ADR-0004; OIK-ADR-0006; OIK-ADR-0014.
- Um padrão único de filtros para busca simples e filtros estruturados, incluindo ordem previsível dos campos, rótulos persistentes, ação `Aplicar filtros`, ação `Limpar filtros`, indicação compreensível dos filtros ativos, preservação do estado compartilhável na URL no web e retorno à primeira página quando o conjunto aplicado mudar. Ações e campos devem se reorganizar sem sobreposição em larguras menores. Fonte: U-01; FR-014; FR-037; NFR-006; NFR-007; OIK-ADR-0006; OIK-ADR-0014.
- Um padrão único de listagens para cabeçalho, alinhamento por tipo de dado, seleção, ordenação, paginação, ações por item, ações em massa, densidade, truncamento seguro e visualização do conteúdo completo. No web, filtros, página, tamanho e ordenação permanecem na URL e listas de volume usam paginação no servidor. Fonte: U-01; FR-014; FR-033; FR-034; OIK-ADR-0006; OIK-ADR-0014.
- Alternativas responsivas para listagens que não cabem numa largura menor. Conteúdo de página, título, filtros, ações, estados e paginação devem refluir; uma região tabular inerentemente bidimensional pode ter rolagem própria, sem obrigar a página inteira a rolar nos dois eixos. Fonte: U-02; U-04; NFR-005; NFR-006; OIK-ADR-0006; OIK-ADR-0014.
- Formulários padronizados para rótulos, obrigatoriedade, ajuda, agrupamento, largura, validação, resumo de erros, foco no primeiro erro, salvamento, cancelamento, sucesso, proteção contra envio repetido e preservação do conteúdo nas recuperações já previstas. Fonte: NFR-006; NFR-007; OIK-ADR-0006; OIK-ADR-0014; OIK-ADR-0016.
- Estados padronizados de carregamento inicial, atualização, conteúdo vazio, nenhum resultado após filtros, sucesso, erro recuperável, erro sem recuperação local, acesso negado, sessão expirada, elevação necessária e indisponibilidade. Cada estado deve dizer o que aconteceu e oferecer o próximo passo disponível, sem expor detalhes técnicos na primeira camada. Fonte: U-02; NFR-007; NFR-008; OIK-ADR-0003; OIK-ADR-0006; OIK-ADR-0014.
- Divulgação progressiva em jornadas complexas e detalhes operacionais: primeiro a tarefa, situação e próximo passo; depois informações adicionais; por último detalhes técnicos seguros sob demanda. Fonte: NFR-007; NFR-008; FR-037; OIK-ADR-0014.
- Aplicação coerente de tema claro, tema escuro, foco e marca da organização nos locais já definidos, mantendo contraste AA e legibilidade em todos os estados interativos. Fonte: NFR-006; OIK-ADR-0006; OIK-ADR-0007; OIK-ADR-0014.
- Migração de todas as telas existentes para os padrões aprovados, remoção das composições locais equivalentes e bloqueio de novas divergências por documentação, exemplos, testes e verificações automatizadas proporcionais. Fonte: U-04; OIK-ADR-0010; OIK-ADR-0014.

## Non-goals (o que fica de fora, explicitamente)

- Trocar React, MUI, MUI X, React Native Paper, roteamento, gerenciamento de estado ou a arquitetura das entradas. A stack já está decidida. Fonte: OIK-ADR-0001; OIK-ADR-0006; OIK-ADR-0007; OIK-ADR-0014.
- Adotar ou copiar um template administrativo completo, inclusive o `omniplus-next`, como dependência estrutural. Referências externas servem para validar padrões de composição, não para substituir o Oikora UI Standard. Fonte: U-03; OIK-ADR-0014.
- Criar ou alterar regras de negócio dos módulos para acomodar o visual. Esta spec padroniza a apresentação e a interação das capacidades existentes. Fonte: U-04; OIK-ADR-0001; OIK-ADR-0004.
- Criar indicadores financeiros, metas, tendências, comparações ou gráficos sem definição de negócio, fonte de dados e decisão associada. O dashboard inicial usa somente contagens e informações já justificadas pelas capacidades do produto. Fonte: U-02; U-05; U-06; BR-012.
- Tornar web e aplicativo visualmente idênticos pixel a pixel. Cada plataforma mantém seus primitivos aceitos; a consistência exigida é de linguagem, significado, hierarquia, comportamento e estados. Fonte: OIK-ADR-0006; OIK-ADR-0007.
- Introduzir nova ferramenta externa de análise de comportamento ou coletar conteúdo de campos, credenciais ou dados pessoais para avaliar a experiência. Uma mudança desse tipo depende da avaliação de privacidade e da decisão arquitetural prevista. Fonte: NFR-008; OIK-ADR-0010; OIK-ADR-0014.
- Alterar os contratos de autorização: a interface continua refletindo as ações e os campos permitidos pelo servidor, sem se tornar autoridade de acesso. Fonte: OIK-ADR-0004; OIK-ADR-0006.

## Regras de negócio

| Regra | Descrição | Fonte |
|---|---|---|
| RN-01 | Todo elemento visível ao usuário pertence ao padrão global ou a um padrão de jornada documentado; uma exceção precisa ter motivo, escopo e aprovação explícitos. | U-04; OIK-ADR-0014 |
| RN-02 | A mesma função mantém composição, posição relativa, rótulo e nome acessível consistentes entre telas; diferenças de domínio ou plataforma podem alterar a apresentação somente quando o significado ou o contexto realmente mudar. | U-01; NFR-006; NFR-007 |
| RN-03 | A interface usa português do Brasil e linguagem da tarefa. Jargão de implementação, códigos, IDs, tokens, webhooks e payloads não aparecem na camada principal. | NFR-004; NFR-007; NFR-008 |
| RN-04 | Rótulos de ação usam caixa de frase, verbo claro e objeto quando necessário para eliminar ambiguidade. Rótulos vagos como `OK`, `Enviar`, `Clique aqui` ou uma frase técnica não são aceitos quando não descrevem o resultado. | U-01; U-02; NFR-007 |
| RN-05 | Filtros estruturados usam os rótulos `Aplicar filtros` e `Limpar filtros`; busca textual pode ser aplicada durante a digitação somente quando o comportamento, o estado de carregamento e a atualização de resultados forem claros e consistentes. | U-01; FR-014; FR-037; OIK-ADR-0014 |
| RN-06 | No web, o estado aplicado de filtro, busca, ordenação, página e tamanho de página é representado por parâmetros tipados e válidos na URL. Recarregar, compartilhar ou voltar preserva a visão aplicada. | OIK-ADR-0006 |
| RN-07 | Alterar busca, filtros ou ordenação reinicia a listagem na primeira página; limpar filtros restaura o estado padrão documentado daquela listagem. | U-02; FR-014; OIK-ADR-0006 |
| RN-08 | Listagem sem dados e listagem sem resultados de filtros são estados distintos: a primeira orienta a ação inicial permitida; a segunda informa que nenhum item corresponde e oferece limpar ou ajustar filtros. | U-02; NFR-007; OIK-ADR-0014 |
| RN-09 | A ação principal de cada contexto deve ser identificável sem competir visualmente com várias ações de igual ênfase. Ações destrutivas não ocupam o lugar da ação principal e exigem a proteção já decidida. | U-02; OIK-ADR-0006; OIK-ADR-0014 |
| RN-10 | Ícone não substitui texto quando o significado não for universal ou quando a ação for crítica. Todo controle somente com ícone possui nome acessível e indicação de foco. | NFR-006; OIK-ADR-0014 |
| RN-11 | Espaçamento, tipografia, cor, borda, raio, elevação, foco e movimento usam tokens do tema. Valores locais equivalentes são proibidos; uma necessidade nova primeiro evolui o token ou o componente compartilhado. | U-01; OIK-ADR-0014 |
| RN-12 | Toda página usa a composição compartilhada correspondente à sua superfície. Cabeçalho, conteúdo, seções e ações não podem ser reconstruídos localmente apenas para obter uma pequena variação visual. | U-01; U-04; OIK-ADR-0014 |
| RN-13 | Componentes e jornadas devem operar por teclado, apresentar foco visível, contraste suficiente, erros identificados por texto, ajuda em posição consistente e nomes acessíveis coerentes, conforme WCAG 2.2 AA. | NFR-006; OIK-ADR-0006; OIK-ADR-0014 |
| RN-14 | Conteúdo essencial e controles devem refluir em largura equivalente a 320 pixels CSS e permanecer utilizáveis com ampliação de 400%, sem perda de informação ou função; regiões bidimensionais inerentes podem ter rolagem própria. | NFR-005; NFR-006; OIK-ADR-0014 |
| RN-15 | Carregamento não apaga conteúdo ainda válido quando uma atualização está em curso. Envio de mutação comunica progresso, impede repetição acidental e termina em sucesso compreensível ou erro recuperável. | U-02; NFR-007; OIK-ADR-0014 |
| RN-16 | A primeira camada de um erro informa situação e próximo passo. Código técnico, `request_id` e correlação segura ficam numa camada avançada quando forem úteis ao suporte. | NFR-008; OIK-ADR-0014 |
| RN-17 | Permissões, ações e campos disponíveis são sempre os devolvidos pelo servidor. Ocultar ou desabilitar um controle melhora a experiência, mas não substitui a autorização no backend. | OIK-ADR-0004; OIK-ADR-0006 |
| RN-18 | Tema claro, tema escuro e cor da organização não podem reduzir contraste, foco, legibilidade ou distinção dos estados interativos abaixo do nível AA. | NFR-006; OIK-ADR-0006; OIK-ADR-0007 |
| RN-19 | Um componente compartilhado só é considerado parte do padrão quando possui contrato de uso, estados, acessibilidade, exemplo verificável e teste do comportamento visível. | OIK-ADR-0010; OIK-ADR-0014 |
| RN-20 | Uma tela só é considerada padronizada quando não mantém composição local duplicada, não apresenta desvio sem registro e passa pelos critérios funcionais, responsivos e de acessibilidade desta spec. | U-04; OIK-ADR-0010; OIK-ADR-0014 |
| RN-21 | A rota inicial autenticada do painel apresenta o dashboard operacional; o conteúdo exibido respeita organização ativa, alcance, igreja e ações permitidas pelo servidor. | U-06; OIK-ADR-0004; OIK-ADR-0006 |
| RN-22 | Todo KPI informa o que está sendo contado, o alcance e o período ou instante de referência quando aplicável. A contagem de pessoas segue a definição oficial de pessoas ativas por vínculo e igreja, com total da organização igual à soma das igrejas. | U-05; BR-012 |
| RN-23 | Todo KPI acionável leva à listagem ou jornada correspondente com o mesmo alcance e filtros que explicam o valor apresentado. O usuário não deve precisar reconstruir manualmente a consulta. | U-02; U-06; NFR-007 |
| RN-24 | O dashboard não exibe cartão vazio, valor falso ou zero de uma capacidade indisponível. Capacidade não entregue ou não autorizada fica ausente; capacidade autorizada sem ocorrências mostra zero com contexto compreensível. | U-02; U-05; OIK-ADR-0004 |
| RN-25 | Pendências, alertas e avisos que requerem ação aparecem antes de informações descritivas. Cor não é o único meio de comunicar prioridade, situação ou severidade. | U-06; NFR-006; NFR-007; OIK-ADR-0014 |
| RN-26 | O dashboard apresenta carregamento, atualização, ausência de dados e falha por região sem impedir o uso das demais regiões que carregaram corretamente. Uma falha não pode ser apresentada como valor zero. | U-02; U-05; NFR-007; OIK-ADR-0014 |

## Casos de borda considerados

- Tela com nenhuma ação permitida: o conteúdo continua compreensível, sem espaço vazio reservado para botões invisíveis e sem sugerir uma ação que o servidor não autorizou. Fonte: OIK-ADR-0004; OIK-ADR-0006.
- Rótulo, nome de pessoa, organização ou valor maior que o espaço disponível: o layout não sobrepõe controles; o texto completo permanece acessível por expansão, quebra adequada ou detalhe, conforme o tipo de conteúdo. Fonte: NFR-006; U-01.
- Filtros numerosos em largura reduzida: campos e ações refluem em ordem previsível; nenhum botão fica cortado ou sobreposto e os filtros ativos continuam identificáveis. Fonte: U-01; NFR-005; NFR-006.
- Tabela larga: somente a região tabular pode rolar horizontalmente; título, busca, filtros, ações, estados e paginação continuam utilizáveis sem rolagem bidimensional da página. Fonte: NFR-005; NFR-006.
- Conteúdo vazio após aplicar filtros: a interface diferencia ausência de cadastros de ausência de correspondências e oferece ajustar ou limpar os filtros aplicados. Fonte: U-02; NFR-007.
- Atualização ou paginação lenta: o conteúdo válido permanece identificável, há indicação de atualização e os controles não provocam envios repetidos acidentais. Fonte: U-02; NFR-007.
- Erro em campo que está fora da seção visível: o resumo informa o erro e a interface conduz a pessoa à seção e ao campo correspondente. Fonte: OIK-ADR-0006.
- Sessão ou elevação expira durante um formulário: a recuperação ocorre sobre o contexto atual e preserva o conteúdo conforme o contrato de sessão já aceito. Fonte: OIK-ADR-0003; OIK-ADR-0006.
- Troca de organização em outra aba: a interface recarrega o contexto sem executar a operação na organização errada e comunica a mudança de maneira compreensível. Fonte: OIK-ADR-0003; OIK-ADR-0006.
- Tema ou cor de organização sem contraste: o valor não é aplicado se violar o contrato de contraste; a interface mantém uma combinação segura. Fonte: NFR-006; OIK-ADR-0006; OIK-ADR-0007.
- Ação disponível no web e no aplicativo: o texto e o resultado são semanticamente equivalentes, mesmo quando o controle visual segue o padrão nativo de cada plataforma. Fonte: U-04; OIK-ADR-0006; OIK-ADR-0007.
- Falha ao carregar parte do frontend após uma publicação: aplica-se a recuperação já definida para a entrada correspondente, sem apresentar uma tela quebrada como estado final. Fonte: OIK-ADR-0006; OIK-ADR-0007.
- Administrador sem permissão para um tipo de pendência ou sem alcance sobre determinada igreja: o KPI e o atalho não revelam a existência nem a quantidade desses registros. Fonte: OIK-ADR-0004; OIK-ADR-0006.
- Uma região do dashboard falha e as demais carregam: a região com falha mostra recuperação própria e as regiões válidas permanecem utilizáveis; o erro não vira zero. Fonte: U-02; NFR-007; OIK-ADR-0014.
- KPI igual a zero: o cartão identifica que não há ocorrências no alcance informado e não usa linguagem de alerta; se houver uma ação inicial útil, ela pode ser oferecida. Fonte: U-02; U-05.
- Número do KPI muda entre a abertura do dashboard e o acesso à lista: a listagem apresenta o estado atual e seus filtros, sem prometer igualdade histórica com um valor já desatualizado. Fonte: U-02; U-05.
- Capacidade prevista, mas ainda não entregue: o dashboard não mostra marcador fictício, `em breve` ou total fabricado; o indicador entra somente quando houver dado real e acesso autorizado. Fonte: U-02; U-05; OIK-ADR-0004.

## Critérios de aceite

- [ ] Existe um inventário de 100% das rotas e telas visíveis do painel, autenticação, área do membro, formulários e páginas públicas, estados de sistema e aplicativo, e cada item está classificado como conforme ou com desvio corrigido.
- [ ] O catálogo do Oikora UI Standard documenta, demonstra e testa ao menos: página, cabeçalho, navegação, seção, cartão, abas, diálogo, painel lateral, botões, menus de ação, campos, ajuda e erro de formulário, filtros, busca, indicadores de filtros ativos, listagem responsiva, tabela, paginação, estado vazio, nenhum resultado, carregamento, sucesso, erro e detalhe técnico progressivo.
- [ ] Todas as telas usam as composições compartilhadas aplicáveis; não existe uma segunda implementação local para a mesma função sem exceção explicitamente registrada e aprovada.
- [ ] Padding, margem, gap, tipografia, cor, borda, raio, elevação, foco e movimento das telas usam tokens aprovados; a verificação não encontra valor visual arbitrário onde já exista token equivalente.
- [ ] Todas as ações visíveis estão em português do Brasil, em caixa de frase e com rótulo que descreve seu efeito; a auditoria não encontra funções iguais com rótulos diferentes nem funções diferentes com rótulos enganosamente iguais.
- [ ] Todos os conjuntos de filtros estruturados usam `Aplicar filtros` e `Limpar filtros`, apresentam os filtros ativos e mantêm seus controles alinhados e utilizáveis nas larguras suportadas.
- [ ] Em todas as listagens web, filtro, busca, ordenação, página e tamanho aplicados são preservados pela URL; recarregar, compartilhar e voltar reproduzem a mesma visão válida.
- [ ] Todas as listagens distinguem carregamento, atualização, vazio, nenhum resultado e erro, e oferecem o próximo passo aplicável em cada estado.
- [ ] Todas as listagens mantêm cabeçalhos, alinhamento por tipo de dado, paginação, seleção e ações consistentes; conteúdo longo não se sobrepõe a outras colunas ou controles e permanece acessível.
- [ ] Em largura equivalente a 320 pixels CSS e com ampliação de 400%, não há perda de conteúdo ou função nem rolagem da página em dois eixos; tabelas inerentemente bidimensionais, quando mantidas, rolam dentro de uma região identificável.
- [ ] Todos os fluxos completos podem ser operados por teclado, com ordem de foco coerente, foco visível, retorno de foco após sobreposições e sem armadilha de teclado.
- [ ] Contraste, nomes acessíveis, identificação textual de erros, ajuda consistente e alvos interativos atendem WCAG 2.2 AA nos temas claro e escuro e nas variações de marca permitidas.
- [ ] Todo formulário mostra validação junto ao campo, leva ao primeiro erro relevante, resume erros não visíveis, preserva os dados nos fluxos de recuperação previstos e impede submissão repetida acidental.
- [ ] Toda jornada complexa apresenta tarefa, pré-requisitos, progresso, validação, recuperação e próximo passo antes de expor detalhes de implementação.
- [ ] Erros operacionais mostram situação e próximo passo na primeira camada; identificadores e correlação seguros aparecem somente sob demanda e nenhum segredo ou dado pessoal desnecessário é exibido.
- [ ] O web e o aplicativo apresentam linguagem, hierarquia de ações, estados e resultados semanticamente coerentes para capacidades equivalentes, respeitando os componentes nativos definidos pelos ADRs.
- [ ] Após autenticação no painel, o administrador chega ao dashboard como tela inicial e visualiza somente KPIs, pendências, avisos e atalhos permitidos pelo seu alcance atual.
- [ ] O dashboard apresenta, quando as capacidades estiverem disponíveis e autorizadas, a contagem oficial de pessoas, pendências operacionais, fichas incompletas, avisos e alertas, além das datas próximas previstas no produto.
- [ ] Cada KPI exibe título, valor, critério, alcance e referência temporal aplicável; nenhum número ambíguo, decorativo ou sem fonte de negócio é apresentado.
- [ ] Cada KPI acionável abre a listagem ou jornada correspondente já configurada para explicar o número, preservando o alcance autorizado.
- [ ] Pendências e alertas que exigem decisão aparecem antes de informações descritivas, com prioridade compreensível sem depender somente de cor.
- [ ] Carregamento, atualização, zero real, capacidade indisponível e erro são visualmente distintos em cada região do dashboard; uma falha nunca é mostrada como zero.
- [ ] O dashboard reflui e permanece operável nas larguras e ampliações exigidas, sem cartões sobrepostos, valores truncados sem acesso ao conteúdo ou mudança arbitrária da ordem de prioridade.
- [ ] Testes de autorização provam que KPIs, contagens e atalhos não revelam dados fora da organização, igreja, alcance ou permissão do usuário.
- [ ] Os testes de comportamento visível, acessibilidade e responsividade cobrem os componentes compartilhados e as composições críticas, e o CI impede regressões objetivas do padrão.
- [ ] A revisão final de todas as telas não encontra desvio sem correção ou exceção expressamente aprovada; portanto, nenhuma superfície do sistema permanece parcialmente padronizada.

## Restrições arquiteturais aplicáveis (ADRs)

| ADR | Decisão | Como impacta esta spec |
|---|---|---|
| OIK-ADR-0001 | React e TypeScript nas interfaces, API JSON como fronteira e um único repositório. | A padronização preserva as entradas e não move regras de negócio para a interface. |
| OIK-ADR-0003 | Contratos de autenticação, sessão, elevação e troca de organização. | Estados e recuperações de sessão precisam ser consistentes sem perder o contexto permitido. |
| OIK-ADR-0004 | O servidor decide autorização, alcance e campos sensíveis. | Menus, campos e ações refletem `meta.acoes` e `meta.campos`; o frontend não deduz autorização. |
| OIK-ADR-0005 | Auditoria, privacidade, lixeira e operações desfazíveis. | Detalhes progressivos e confirmações não podem expor valores pessoais nem contrariar retenção e reversibilidade. |
| OIK-ADR-0006 | SPA Vite, MUI, DataGrid, URL como estado das listas, formulários e WCAG 2.2 AA. | Define a base técnica e os contratos do frontend web que o padrão deve completar e uniformizar. |
| OIK-ADR-0007 | Aplicativo Expo com React Native Paper e regras compartilhadas sem reutilizar a tela web. | O app adota a mesma linguagem e semântica, com composição adequada à plataforma nativa. |
| OIK-ADR-0010 | Qualidade, testes, CI e observabilidade. | O padrão precisa de verificação automatizada proporcional e não pode registrar PII ou segredos. |
| OIK-ADR-0014 | Oikora UI Standard sobre MUI, linguagem de tarefa, divulgação progressiva e jornadas guiadas. | É a decisão central desta spec; referências externas não substituem o padrão próprio. |
| OIK-ADR-0016 | Rascunhos de jornadas longas ficam no servidor. | Padronizações de retomar, abandonar e concluir devem respeitar o estado persistido da jornada. |

## Pontos em aberto

- Nenhum ponto de produto em aberto para iniciar o plano técnico. Os valores exatos dos tokens, o mapa de componentes existentes para o catálogo e a ordem segura de migração são decisões de implementação do `plan.md`, limitadas por esta spec e pelos ADRs aceitos.
