# OIK-PLAN-0005: Padronização completa do frontend

**Spec relacionada:** OIK-SPEC-0005
**Status:** Aprovado pelo usuário
**Data:** 2026-12-06

## Modelo de dados

Não haverá tabela, entidade de domínio ou migração exclusiva do dashboard. Indicadores são projeções de leitura calculadas pelos módulos que já são donos dos dados, sempre com o mesmo alcance e as mesmas permissões das consultas detalhadas.

Cada resumo terá um envelope comum: `gerado_em`, `alcance`, `indicadores` e `avisos_de_disponibilidade`. Cada indicador terá `chave`, `rotulo`, `valor`, `criterio`, `referencia_temporal`, `prioridade` e `destino`. Um dado indisponível ou não autorizado não será convertido em zero: o indicador será omitido ou retornará estado explícito de indisponibilidade.

As primeiras projeções usarão apenas capacidades existentes:

- Pessoas: pessoas ativas no alcance, fichas incompletas, suspeitas de duplicidade, transferências pendentes e datas próximas já suportadas pelo módulo;
- Avisos: avisos não lidos e alertas operacionais que o módulo realmente conheça;
- Autorização: solicitações de permissão pendentes, quando visíveis para o ator atual.

Pendências de vínculo de conta, alterações cadastrais, formulários públicos e exclusões só serão incorporadas quando as respectivas capacidades e fontes reais existirem. A composição visual já aceitará novos indicadores, sem fabricar valores nem antecipar persistência.

## Contratos de API

Serão criadas consultas de resumo nos módulos proprietários, seguindo o versionamento e o envelope HTTP existentes:

```http
GET /api/v1/pessoas/resumo-operacional
GET /api/v1/avisos/resumo-operacional
GET /api/v1/autorizacao/solicitacoes/resumo-operacional
```

Resposta conceitual de cada endpoint:

```json
{
  "data": {
    "gerado_em": "2026-12-06T15:00:00Z",
    "alcance": { "tipo": "organizacao", "id": "..." },
    "indicadores": [
      {
        "chave": "transferencias_pendentes",
        "rotulo": "Transferências pendentes",
        "valor": 3,
        "criterio": "Transferências que aguardam decisão no alcance atual",
        "referencia_temporal": null,
        "prioridade": "acao",
        "destino": "/operacoes-pessoas?tipo=transferencia&status=pendente"
      }
    ],
    "avisos_de_disponibilidade": []
  }
}
```

O servidor valida autorização, alcance e destino; o frontend não infere permissões pelo valor. Os endpoints são independentes para permitir carregamento paralelo e falha isolada. A rota inicial mostra a região que respondeu e apresenta recuperação localizada nas demais, sem tratar falha como valor zero. Contratos serão formalizados antes da implementação com testes de feature e tipos TypeScript correspondentes.

## Arquitetura de frontend e padrão de componentes

A rota `/` continuará sendo uma page de composição. `InicioPainel` reunirá widgets publicados pelas APIs públicas das features Pessoas, Avisos e Autorização; nenhuma feature importará arquivos internos de outra. TanStack Query carregará os resumos em paralelo, com chaves de cache por organização e alcance.

O trabalho evoluirá o Oikora UI Standard em quatro camadas:

1. tokens semânticos: espaçamento, larguras, tipografia, raios, bordas, foco, estados e movimento;
2. primitivos compartilhados: página/cabeçalho, grupos de ações, painel de filtros, indicador, estados e região responsiva de listagem;
3. componentes de feature: conteúdo, critério, prioridade, destino e regras de cada KPI ou fluxo;
4. pages: somente composição de features e definição da hierarquia da tela.

`PaginaDoPainel`, `FiltrosNaUrl`, `TabelaDeRegistros` e os componentes de estado serão evoluídos antes de migrar telas. O catálogo documentará variantes, exemplos, comportamento responsivo, acessibilidade, textos aprovados e quando não usar cada componente. Os conjuntos de filtros adotarão `Aplicar filtros` e `Limpar filtros`; ações usarão verbo + objeto e nomes estáveis.

Será criado um inventário rastreável de rotas e telas. Cada item registrará superfície, jornada, composição, componentes, estados, conformidade e eventual desvio aprovado. O inventário é o critério de cobertura para chegar a 100% do sistema existente e passa a ser obrigatório para novas telas das specs reservadas.

## Bibliotecas e frameworks selecionados

| Escolha | Motivo | ADR relacionado |
|---|---|---|
| React + TypeScript + Vite | Preservar a SPA e a tipagem já aprovadas | OIK-ADR-0001, OIK-ADR-0006 |
| MUI 7 e MUI X DataGrid | Base visual e de listagens já adotada pelo Oikora | OIK-ADR-0006, OIK-ADR-0014 |
| TanStack Router e Query | URL como estado das listas e consultas paralelas/cacheadas | OIK-ADR-0006 |
| React Testing Library + Vitest | Validar comportamento visível, acessibilidade e contratos dos componentes sem trocar a stack | OIK-ADR-0006, OIK-ADR-0010 |
| React Native Paper, quando o aplicativo existir | Manter a semântica do padrão com composição nativa, sem reutilizar telas web | OIK-ADR-0007 |

Nenhuma biblioteca nova de design system, dashboard, gráficos ou estado será adicionada. Um gráfico só será introduzido por requisito posterior que prove ser melhor que número, lista ou comparação textual.

## Estratégia de migração

1. Congelar a linha de base: inventariar rotas, componentes, cópias, estados e desvios; registrar evidências nos temas e larguras suportados.
2. Consolidar documentação, tokens e componentes compartilhados, com exemplos e testes de contrato antes de alterar páginas.
3. Implementar e testar os resumos por módulo; depois compor o dashboard inicial com carregamento, vazio, indisponibilidade, erro isolado e ações diretas.
4. Migrar o painel por famílias de tela: páginas e navegação; filtros e listagens; formulários e jornadas; estados, diálogos e detalhes.
5. Migrar autenticação e recuperação de acesso. Área do membro, páginas públicas e aplicativo adotarão o catálogo ao serem construídos pelas specs já reservadas, com gate de conformidade desde a primeira tela.
6. Executar auditoria final do inventário, temas, teclado, foco, 320 CSS px, zoom de 400%, conteúdo longo e permissões; remover apenas implementações antigas comprovadamente sem consumidores.

Cada etapa será entregue em onda reversível. Componentes antigos coexistirão temporariamente com os novos durante a migração; o rollback de uma onda será a reversão de seus consumidores, sem rollback de dados. Não haverá migração de banco.

## Estratégia de testes e gates

- testes de feature da API provam contagem, alcance, autorização, ausência de PII e indisponibilidade;
- testes React Testing Library provam hierarquia, nomes acessíveis, teclado, estados, filtros na URL, ação dos KPIs e falha isolada;
- testes dos componentes compartilhados cobrem todas as variantes aprovadas e impedem regressões de contrato;
- lint e regras de importação existentes impedem acesso a internals de features; restrições locais do ESLint serão ampliadas sem nova dependência quando uma regra puder ser automatizada;
- a inspeção responsiva e dos dois temas usa uma matriz registrada no inventário; nenhuma tela é concluída sem evidência de conformidade;
- os gates existentes de lint, tipos, testes e build rodam ao final de cada task e da onda.

## Avaliação nos 5 pilares do projeto

| Pilar | Como este plano atende |
|---|---|
| Desempenho | Resumos agregados no servidor, payloads pequenos, consultas paralelas, cache por alcance e ausência de gráficos pesados. Consultas serão medidas e indexadas somente com evidência. |
| Simplicidade de manutenção | Um catálogo, tokens semânticos, componentes com responsabilidade definida e inventário único substituem decisões locais repetidas. |
| Boas práticas | Ownership por módulo, URL como estado, progressive disclosure, WCAG 2.2 AA, TDD e textos orientados à tarefa. |
| Escalabilidade | Novos KPIs entram pelo módulo proprietário e novos canais adotam a mesma semântica sem acoplar renderização web e nativa. |
| Observabilidade / logs | Falhas de cada resumo terão operação, módulo, alcance não sensível, status e trace; nunca valores pessoais. O frontend preservará propagação de trace e contexto da operação. |

## Restrições de ADRs aplicadas

- OIK-ADR-0001: o navegador continua consumindo exclusivamente a API Laravel.
- OIK-ADR-0003 e OIK-ADR-0004: organização, alcance e permissões são aplicados no servidor a toda contagem.
- OIK-ADR-0005: KPIs e logs não expõem PII; destinos respeitam auditoria, retenção e reversibilidade.
- OIK-ADR-0006: SPA, MUI, DataGrid, Router/Query, URL nas listas e WCAG 2.2 AA permanecem a base.
- OIK-ADR-0007: o futuro app compartilha semântica, não componentes de tela web.
- OIK-ADR-0010: testes e observabilidade são proporcionais a cada comportamento e operação.
- OIK-ADR-0014: o Oikora UI Standard prevalece sobre referências externas, com linguagem de tarefa e divulgação progressiva.
- OIK-ADR-0016: jornadas longas mantêm rascunhos no servidor e não serão reduzidas a estado local por padronização visual.

Não é necessário novo ADR: a solução não cria stack, módulo, persistência ou direção de dependência nova. Os resumos são métodos de leitura adicionais dentro dos módulos proprietários, e a composição na page segue as fronteiras já aceitas. Se a implementação exigir agregação backend entre módulos ou uma nova ferramenta estrutural, o trabalho pausa para decisão arquitetural antes dessa mudança.

## Riscos e pontos em aberto

- Algumas capacidades do catálogo de KPIs pertencem a specs futuras. Elas permanecerão ausentes, e não exibidas como zero, até possuírem fonte real e autorização.
- Contagens agregadas podem revelar informação por inferência em alcances muito restritos; os testes devem validar as mesmas regras de visibilidade das listas de origem.
- Tabelas densas podem exigir composição responsiva específica. Exceções só serão aceitas com justificativa no inventário, região de rolagem identificável e nenhuma perda de função.
- O plano não tem decisão de produto pendente. A publicação das tasks no GitHub depende da aprovação deste documento.
