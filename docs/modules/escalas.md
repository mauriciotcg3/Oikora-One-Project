# Módulo: Escalas

**Última atualização:** 2026-12-17
**Arquivos principais:** `api/app/Modules/Escalas/**`; `api/app/Shared/Modulos/**`; `api/app/Shared/Rotinas/**`

## Visão geral

Montagem, publicação e resposta das escalas de voluntários, e a estrutura de ministérios. Hoje existe a estrutura: ministérios, cargos, ocupantes, quem lidera o quê, quem pode montar escala, membros, funções, habilidades e regras de serviço. As escalas chegam na T-12.

## Regras de negócio ativas

| ID | Regra | Onde está implementada | Origem |
|---|---|---|---|
| RN-02 | Ministério pertence a uma igreja, com nome único nela, sem diferenciar maiúsculas (o inativo também ocupa o nome). O pai é opcional, ativo, da mesma igreja e de um nível só. | `Application/Estrutura/Ministerios/ConferenciaDoMinisterio.php`; `ministerios_nome_unico`; `ministerios_pai_de_um_nivel` | OIK-SPEC-0006 T-07 |
| RN-24 | Pai com sub-ministérios ativos não é desativado nem excluído: 422 `tem_subministerios_ativos`, com a lista. Excluído o pai, sub-ministério inativo fica sem pai. | `AlterarMinisterio`; `ExcluirMinisterio` | OIK-SPEC-0006 T-07 |
| RN-26 | Desativar publica `MinisterioDesativado` depois do commit. O cancelamento das escalas é da T-18. | `Domain/Estrutura/MinisterioDesativado.php` | OIK-SPEC-0006 T-07 |
| RN-03 | Cargo com `lideranca` faz o ocupante liderar o ministério e os sub-ministérios dele. Cargo sem liderança só identifica. Líder de um sub-ministério não lidera os irmãos nem o pai. | `Infrastructure/Estrutura/LiderancaDeMinisterioPostgres.php` | OIK-ADR-0017 §1–§2 |
| RN-04 | Só Pessoa com acesso ativo na organização ocupa cargo. A troca vale na hora; o anterior continua membro, e o novo vira membro. Os dois são avisados. | `Application/Estrutura/Cargos/Ocupacao.php`; `DefinirOcupante.php` | OIK-ADR-0017 §5 |
| — | Excluir o cargo ou o ministério retira antes o ocupante, com aviso e auditoria. Ligar ou desligar a liderança de um cargo ocupado é auditado. | `ExcluirCargo`; `ExcluirMinisterio`; `AlterarCargo` | NFR-005; OIK-SPEC-0006 T-07 |
| RN-05 | O líder concede e retira "criar escala" a um membro do ministério ou do pai (`pessoa_nao_e_membro`). A delegação vale só para o ministério dela, não para os sub-ministérios, e enquanto a pessoa for membro. Quem recebe monta a escala, mas não lidera nem concede. Ela continua depois da troca de líder. A pessoa é avisada, e o ato é auditado com o líder como autor. | `Application/Estrutura/Delegacoes/*`; `LiderancaDeMinisterioPostgres` | OIK-ADR-0017 §3; OIK-SPEC-0006 T-09 |
| — | Incluir membro exige Pessoa existente na organização. Remover encerra a participação (a linha fica, com a data) e retira as delegações que dependiam dela. Quem ocupa cargo não sai antes de deixar o cargo: 422 `membro_ocupa_cargo`. | `Application/Estrutura/Membros/IncluirMembro.php`; `RemoverMembro.php` | OIK-SPEC-0006 T-10 |
| — | Função tem nome único no ministério e ordem própria. A ordenação recebe todas as funções (`funcoes_divergentes`). Função não é excluída: fica inativa. | `Application/Estrutura/Funcoes/GestaoDeFuncoes.php` | OIK-SPEC-0006 T-10 |
| — | Cada membro tem as funções que sabe fazer, com nível. | `Application/Estrutura/Membros/DefinirHabilidades.php` | OIK-SPEC-0006 T-10 |
| — | Regra de serviço da Pessoa, única para todos os ministérios e igrejas: dias da semana, períodos, máximo no mês, uma vez por dia e par preferido, que não pode ser ela mesma (`par_e_a_mesma_pessoa`). Quebrar a regra só avisa, nunca impede (RN-09); quem avisa é a montagem da escala. | `Domain/Estrutura/RegraDeServico.php`; `DefinirRegraDeServico.php` | OIK-SPEC-0006 T-10 |
| — | A liderança é calculada uma vez por pedido. Sem conta, sem acesso ativo ou em ministério desativado, a resposta é não. | `LiderancaDeMinisterioPostgres` | OIK-ADR-0017 §2 |
| RN-23 | As rotinas rodam uma vez por organização disponível, com o contexto de RLS dela e a hora no fuso dela. | `Infrastructure/Console/RodarRotinas`; `RodarRotinaDaOrganizacao` | OIK-SPEC-0006 T-04; OIK-ADR-0018 §5 |
| — | A falha de uma rotina desfaz só o que ela gravou, vai para o log e não impede as demais; o próximo ciclo tenta de novo. | `RodarRotinaDaOrganizacao` | OIK-SPEC-0006 T-04 |
| — | Escalas só usa os Contracts de Programação, Pessoas, Organização, Avisos, Auditoria, Autorização e Identidade; nenhum módulo entra em Escalas fora de `Contracts`. | `tests/Arquitetura/FronteirasEscalasTest.php` | OIK-ADR-0018 §3 |

## Interfaces / contratos expostos

- `escalas:rotinas`: comando agregador, agendado a cada 15 minutos em `api/routes/console.php`; distribui um job por organização e rotina.
- `Infrastructure/Rotina`: interface `executar(int $organizacaoId, CarbonImmutable $agora)`. A rotina precisa ser idempotente.
- **Painel (`/api/v1/painel`, com `ministerios.gerir`):** `GET|POST /ministerios`, `PUT|DELETE /ministerios/{id}`, `GET|POST /ministerios/{id}/cargos`, `PUT|DELETE /cargos/{id}`, `PUT /cargos/{id}/ocupante` (`pessoa` null deixa vago).
- **Painel, com `ministerios.membros.gerir`:** `GET|POST /ministerios/{id}/membros` e `DELETE /ministerios/{id}/membros/{membro}`.
- **Líder (`/api/v1/membro/lideranca/ministerios/{ministerio}`):** `GET|POST /delegacoes` e `DELETE /delegacoes/{id}`; `GET|POST /membros`, `DELETE /membros/{id}`, `PUT /membros/{id}/habilidades` e `GET|PUT /membros/{id}/regras`; `GET|POST /funcoes`, `PUT /funcoes/{id}` e `PUT /funcoes/ordem`. Quem só tem a delegação recebe 403 `capacidade_de_lider` no que é do líder.
- **Contract `LiderancaDeMinisterio`:** `lidera`, `podeMontar`, `ministeriosLiderados` e `ministeriosQuePodeMontar` (id → uuid), sobre a Pessoa da sessão.
- **Middleware `AutorizarLideranca`:** para rotas do líder com `{ministerio}`: `AutorizarLideranca::class.':lidera'` ou `':monta'`. Nega com 403 `nao_lidera`, exista o ministério ou não.

### Onde criar arquivos novos

`EscalasServiceProvider` descobre tudo por varredura (`ModuloServiceProvider`); task nova só edita o provider para ligar uma interface à implementação.

| O quê | Onde |
|---|---|
| Rotas do painel (`/api/v1/painel`) | `Presentation/rotas-painel*.php` ou `Presentation/<Assunto>/rotas-painel*.php` |
| Rotas do membro (`/api/v1/membro`) | `Presentation/rotas-membro*.php` ou `Presentation/<Assunto>/rotas-membro*.php` |
| Ouvintes | `Application/<Assunto>/Reacoes/*.php`; o fato é o tipo do primeiro parâmetro de `handle` |
| Rotinas | `Infrastructure/Rotinas/*.php` ou `Infrastructure/<Assunto>/Rotinas/*.php` |
| Migrations | `Infrastructure/Database/Migrations` |

## Dependências

- **Depende de:** Contracts `ConsultaOrganizacoes` e `CatalogoIgrejas` (Organização), `AcessoDeMembro` e `AcessosDaOrganizacao` (Identidade), `ContatosDaPessoa` e `ExibicaoDaPessoa` (Pessoas), `Avisos`, `AlcanceAtual` (Autorização), `Auditoria` e Tenancy/RLS.
- **É usado por:** Identidade, pelo Contract `LiderancaDeMinisterio`, para a liderança no `/me`.

## Decisões arquiteturais relevantes

| ADR | Como afeta este módulo |
|---|---|
| OIK-ADR-0017 | Ministérios, cargos e permissões. |
| OIK-ADR-0018 | Fronteira com Programação, rotinas e fuso. |
| OIK-ADR-0019 | Área do membro e avisos. |

## Observabilidade — o que o suporte deve saber

- **Eventos logados:** `escalas.lideranca.denied` (ministério, `capacidade`, `acesso_id` e `motivo`: `nao_lider`, `delegacao_ausente`, `fora_da_hierarquia` ou `sem_pessoa`); `escalas.cargo_criado`, `escalas.cargo_alterado` e `escalas.cargo_excluido`; `escalas.rotina.concluida` (com `duration_ms`) e `escalas.rotina.falhou` (com a classe do erro, sem a mensagem, que pode ter dado pessoal), ambos com organização e rotina.
- **Membros e funções, só no log:** `ministerio.membro_incluido`, `ministerio.membro_removido`, `ministerio.habilidades_definidas`, `escalas.regra_de_servico_definida` (sem o conteúdo da regra), `ministerio.funcao_criada`, `ministerio.funcao_alterada` e `ministerio.funcoes_ordenadas`. O catálogo da T-02 não tem evento de auditoria para eles.
- **Auditoria das delegações:** conceder e retirar, com o ministério e a Pessoa; o autor é a Pessoa do líder (canal `membro`).
- **Auditoria:** `ministerio.criado`, `ministerio.alterado`, `ministerio.desativado`, `ministerio.excluido`, `ministerio.cargo_ocupado` (na troca, com a Pessoa anterior e a nova) e `ministerio.cargo_desocupado`.

## Pontos em aberto / riscos conhecidos

- ⚠️ O líder ainda não tem como procurar a Pessoa a incluir: `POST /membros` recebe o uuid. A busca precisa de uma decisão sobre o que o líder pode ver da ficha (tela da T-14).
- ⚠️ A ficha não guarda a autorização do responsável: enquanto isso, o aniversário de menor de idade não aparece para a equipe.
- ⚠️ A secretaria inclui e remove membros, mas não marca funções nem regras: o plano só prevê isso para o líder.
- ⚠️ Excluir ministério ainda não pede o nome (RN-15): a regra depende de haver escala (T-12).
- ⚠️ Mesclar fichas não leva cargos nem participação para a Pessoa mantida.
- ⚠️ A ocupação aceita Pessoa de outra igreja da mesma organização, como diz a RN-04.

## Changelog

| Data | Mudança | Origem (task/spec/adr) |
|---|---|---|
| 2026-12-17 | Delegação "criar escala" e liderança no `/me`. | OIK-SPEC-0006 T-09 |
| 2026-12-17 | Funções, membros, habilidades e regras de serviço. | OIK-SPEC-0006 T-10 |
| 2026-12-15 | Ministérios, hierarquia, cargos, ocupantes e membros; Contract `LiderancaDeMinisterio` e middleware `AutorizarLideranca`. | OIK-SPEC-0006 T-07 |
| 2026-12-10 | Criação do módulo: provider por varredura e rotinas por organização. | OIK-SPEC-0006 T-04 |
