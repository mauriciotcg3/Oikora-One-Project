# Oikora UI Standard

Este documento é o contrato prático da interface do painel. O MUI fornece os primitivos; o Oikora define linguagem, composição, estados e comportamento. A galeria local em `/painel/galeria` é o catálogo executável em desenvolvimento.

Decisões de origem: [experiência da interface](../adr/0014-padrao-de-experiencia-da-interface.md), [frontend web](../adr/0006-frontend-web.md) e [rascunhos de jornada no servidor](../adr/0016-rascunhos-de-jornada-no-servidor.md).

O [inventário de telas e conformidade](inventario-de-telas.md) é a linha de base verificável do padrão. Toda rota visível precisa declarar superfície, jornada, composição, estados, responsividade e situação. Um desvio só pode permanecer aberto quando registra a razão objetiva e a tarefa que o corrigirá; superfícies previstas, mas ainda não implementadas, ficam separadas das rotas atuais.

## Tokens e temas

Use apenas o tema e os `tokens` exportados por `shared/ui`. As cores têm função semântica e nunca são a única forma de comunicar estado. Espaçamento, tipografia, raios e elevação vêm do tema; uma feature não cria um segundo sistema visual. Claro, escuro e preferência do sistema devem preservar contraste, foco visível e hierarquia.

O painel segue `prefers-color-scheme` por padrão; o seletor do cabeçalho troca para claro, escuro ou sistema e o navegador guarda a escolha (`CHAVE_MODO_DE_COR`, preferência de quem usa). A cor primária da organização (`GET /painel/organizacao`) entra pelo `criarTemaOikora` e passa por `corLegivel`, que escurece ou clareia o tom até ter 4,5:1 sobre o papel e o fundo de cada esquema; cor inválida volta ao café/mel do Oikora. A tela de login usa o mesmo tema e é a referência visual: título forte, texto de apoio secundário, botões arredondados e Poppins.

## Layout e reflow

Toda tela autenticada usa `PaginaDoPainel` e funciona de 320 px CSS (zoom de 400% em 1280 px) a monitores ultrawide, sem rolagem horizontal da página (WCAG 1.4.10). O menu lateral fica fixo a partir de 900 px e vira gaveta abaixo disso; o conteúdo tem largura máxima (`estreita`, `media`, `larga`) e fica centrado. Grades usam `minmax(min(100%, Nrem), 1fr)` para nunca exigir mais largura que a tela; só uma faixa de abas pode rolar dentro dela, com botões de rolagem.

A navegação de retorno usa sempre o slot `voltar` de `PaginaDoPainel`. O componente mantém o retorno como link, acrescenta uma seta direcional, estados claros de foco e hover e espaço suficiente antes do título. Não crie links de retorno soltos no cabeçalho nem dependa apenas de cor ou sublinhado para comunicar essa ação.

## Componentes públicos

- `AjudaContextual`: explicação curta e opcional, fora do fluxo principal.
- `ConfirmacaoIrreversivel`: confirmação modal para ação destrutiva; foco inicial na opção segura e Escape cancela.
- `DetalheEmCamadas`: resumo de negócio primeiro e informações técnicas somente sob demanda.
- `DetalhesTecnicos`: request ID, trace ID e códigos copiáveis; nunca dados pessoais, segredos ou conteúdo sensível.
- `EstadoCarregando`: comunica uma espera sem simular conteúdo disponível.
- `EstadoVazio`: explica por que não há conteúdo e oferece, quando aplicável, um próximo passo.
- `EstadoSucesso`: confirma o resultado e seu efeito em linguagem da tarefa.
- `EstadoAviso`: condição que merece atenção, mas não impede a continuidade.
- `EstadoErro`: falha recuperável, ação de tentar novamente e correlação técnica recolhida.
- `EstadoIndisponivel`: serviço temporariamente inacessível, distinguido de erro de validação.
- `FiltrosNaUrl`: filtros validados e reproduzíveis; aplicar e limpar voltam à primeira página.
- `PaginaDoPainel`: moldura da tela — título de nível 1, descrição, ações, navegação de retorno padronizada e largura máxima.
- `GrupoDeAcoes`: preserva a ordem principal/secundária declarada e faz reflow sem sobreposição em largura estreita.
- `BotaoLink` e `LinkTexto`: navegação dentro do painel pelo `Link` do roteador (sem `href` cru, `window.location` ou `pushState`).
- `TabelaDeRegistros`: tabela paginada no servidor, navegável por teclado; falha usa texto e ícone além da cor. Abaixo de 900 px vira lista de cartões com o rótulo de cada coluna; aceita seleção de linhas que sobrevive à troca de página e um texto curto visível no botão da linha (`textoAbrir`).
- `IndicadorOperacional`: apresenta rótulo, valor ou indisponibilidade, critério, referência e ação sem conhecer domínio ou endpoint.
- `RegiaoDePrioridades`: ordena prioridades recebidas e sempre comunica o nível por texto, não apenas por cor.
- `JornadaGuiada`: valida cada etapa, preserva respostas ao voltar e confirma antes de concluir.

Hooks e utilitários (`useFiltrosDaUrl`, `usePaginacaoDaUrl`, `lerFiltros`, `lerPaginacao`) sustentam esses componentes e não são elementos visuais.

## Contratos de comportamento

Estados de carregamento, vazio, sucesso, aviso, erro e indisponibilidade devem orientar a pessoa sobre o que ocorreu e o próximo passo. Mensagens de domínio ficam na feature e passam por i18n. Detalhes internos ficam fechados por padrão: um código de erro da API (`operacao_expirada`) vira texto da feature, e código desconhecido cai numa mensagem pelo status HTTP, nunca no código cru. Toda ação que não muda de tela confirma o resultado (sucesso anunciado como `status`) e mostra o erro junto dela.

Filtros, página e tamanho da página vivem na URL. Dados remotos ficam no React Query; dados de formulário ficam no React Hook Form; seleção efêmera fica no componente. Não se cria estado global para conveniência.

O vocabulário padrão de filtros é `Aplicar filtros` e `Limpar filtros`. Os filtros já aplicados aparecem identificados acima do formulário; aplicar por botão ou Enter cria uma entrada navegável no histórico e volta à primeira página, enquanto limpar remove apenas os filtros e a página, preservando ordenação e demais parâmetros da rota.

Tabelas consultam apenas a página visível. `carregando`, `atualizando`, `vazio`, `sem resultados` e `erro` são estados distintos; atualizar preserva os registros já disponíveis. Colunas declaram o tipo `texto`, `numero` ou `data` para alinhamento consistente, conteúdo longo quebra dentro da célula e a região tabular tem nome e rolagem própria. Uma linha abre detalhe por controle textual com nome acessível. Jornadas longas salvam rascunhos no servidor, nunca em local storage; conflito entre abas exige recarregar a versão atual, sem merge implícito.

Indicadores operacionais nunca convertem dado indisponível ou não autorizado em zero. Cada indicador explica o critério e a referência do valor e, quando acionável, leva ao trabalho correspondente. Prioridades preservam a ordem semântica recebida também em largura estreita e usam texto explícito (`alta`, `média`, `baixa`) além do tratamento visual.

Todo fluxo funciona por teclado, mantém ordem de foco previsível, associa rótulos aos campos e não depende apenas de cor, posição ou ícone. Conteúdo originado de pessoas é renderizado como texto, sem HTML bruto.

## Jornadas de referência

1. **Pessoas** — cadastro por etapas, validação junto ao campo, confirmação e retorno claro de sucesso ou erro.
2. **Avisos** — filtros compartilháveis, tabela paginada no servidor e detalhe em camadas.
3. **WhatsApp** — operação longa salvável e retomável; credenciais e tokens de provedor são proibidos no rascunho.
4. **Auditoria** — filtros na URL, destaque textual de falha, trilha por alvo e correlação técnica somente sob demanda.

## Evolução do catálogo

Um novo componente compartilhado precisa, na mesma mudança, de export público, exemplo real na galeria, descrição neste documento e teste de comportamento visível. Antes de promover uma composição de feature para `shared/ui`, confirme uso real em mais de uma feature e remova qualquer regra de domínio.

Uma nova rota ou entrada visual também precisa atualizar o inventário na mesma mudança. A classificação `Conforme` exige evidência no contrato e nos testes aplicáveis; `Parcial` identifica adoção incompleta; `Desvio` identifica uma divergência objetiva. `Parcial` e `Desvio` sempre apontam para uma tarefa de correção, e a certificação final não pode encerrar enquanto alguma dessas situações permanecer sem correção ou exceção expressamente aprovada.

## Certificação do padrão

A certificação global cruza o inventário de rotas, as composições canônicas, o vocabulário de filtros, a Public API, a documentação e os exemplos ou testes verificáveis dos componentes públicos. Ela falha se uma rota atual estiver pendente, se um desvio não tiver decisão registrada ou se uma superfície futura for apresentada como implementada.

O gate executável está em `web/src/shared/ui/__tests__/conformidadeGlobal.test.tsx`; a matriz final de evidências da OIK-SPEC-0005 está em `docs/spec/0005-padronizacao-completa-do-frontend/evidencias.md`.
