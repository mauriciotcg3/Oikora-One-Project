# Módulo: Escalas

**Última atualização:** 2026-12-15
**Arquivos principais:** `api/app/Modules/Escalas/**`; `api/app/Shared/Modulos/**`; `api/app/Shared/Rotinas/**`

## Visão geral

Montagem, publicação e resposta das escalas de voluntários, e a estrutura de ministérios. Hoje existe a estrutura: ministérios, cargos, ocupantes e quem lidera o quê. As escalas chegam na T-12.

## Regras de negócio ativas

| ID | Regra | Onde está implementada | Origem |
|---|---|---|---|
| RN-02 | Ministério pertence a uma igreja, com nome único nela, sem diferenciar maiúsculas (o inativo também ocupa o nome). O pai é opcional, ativo, da mesma igreja e de um nível só. | `Application/Estrutura/Ministerios/ConferenciaDoMinisterio.php`; `ministerios_nome_unico`; `ministerios_pai_de_um_nivel` | OIK-SPEC-0006 T-07 |
| RN-24 | Pai com sub-ministérios ativos não é desativado nem excluído: 422 `tem_subministerios_ativos`, com a lista. Excluído o pai, sub-ministério inativo fica sem pai. | `AlterarMinisterio`; `ExcluirMinisterio` | OIK-SPEC-0006 T-07 |
| RN-26 | Desativar publica `MinisterioDesativado` depois do commit. O cancelamento das escalas é da T-18. | `Domain/Estrutura/MinisterioDesativado.php` | OIK-SPEC-0006 T-07 |
| RN-03 | Cargo com `lideranca` faz o ocupante liderar o ministério e os sub-ministérios dele. Cargo sem liderança só identifica. Líder de um sub-ministério não lidera os irmãos nem o pai. | `Infrastructure/Estrutura/LiderancaDeMinisterioPostgres.php` | OIK-ADR-0017 §1–§2 |
| RN-04 | Só Pessoa com acesso ativo na organização ocupa cargo. A troca vale na hora; o anterior continua membro, e o novo vira membro. Os dois são avisados. | `Application/Estrutura/Cargos/Ocupacao.php`; `DefinirOcupante.php` | OIK-ADR-0017 §5 |
| — | Excluir o cargo ou o ministério retira antes o ocupante, com aviso e auditoria. Ligar ou desligar a liderança de um cargo ocupado é auditado. | `ExcluirCargo`; `ExcluirMinisterio`; `AlterarCargo` | NFR-005; OIK-SPEC-0006 T-07 |
| — | A liderança é calculada uma vez por pedido. Sem conta, sem acesso ativo ou em ministério desativado, a resposta é não. | `LiderancaDeMinisterioPostgres` | OIK-ADR-0017 §2 |
| RN-23 | As rotinas rodam uma vez por organização disponível, com o contexto de RLS dela e a hora no fuso dela. | `Infrastructure/Console/RodarRotinas`; `RodarRotinaDaOrganizacao` | OIK-SPEC-0006 T-04; OIK-ADR-0018 §5 |
| — | A falha de uma rotina desfaz só o que ela gravou, vai para o log e não impede as demais; o próximo ciclo tenta de novo. | `RodarRotinaDaOrganizacao` | OIK-SPEC-0006 T-04 |
| — | Escalas só usa os Contracts de Programação, Pessoas, Organização, Avisos, Auditoria, Autorização e Identidade; nenhum módulo entra em Escalas fora de `Contracts`. | `tests/Arquitetura/FronteirasEscalasTest.php` | OIK-ADR-0018 §3 |

## Interfaces / contratos expostos

- `escalas:rotinas`: comando agregador, agendado a cada 15 minutos em `api/routes/console.php`; distribui um job por organização e rotina.
- `Infrastructure/Rotina`: interface `executar(int $organizacaoId, CarbonImmutable $agora)`. A rotina precisa ser idempotente.
- **Painel (`/api/v1/painel`, com `ministerios.gerir`):** `GET|POST /ministerios`, `PUT|DELETE /ministerios/{id}`, `GET|POST /ministerios/{id}/cargos`, `PUT|DELETE /cargos/{id}`, `PUT /cargos/{id}/ocupante` (`pessoa` null deixa vago).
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

- **Depende de:** Contracts `ConsultaOrganizacoes` e `CatalogoIgrejas` (Organização), `AcessoDeMembro` e `AcessosDaOrganizacao` (Identidade), `ContatosDaPessoa` (Pessoas), `Avisos`, `AlcanceAtual` (Autorização), `Auditoria` e Tenancy/RLS.
- **É usado por:** nenhum módulo ainda.

## Decisões arquiteturais relevantes

| ADR | Como afeta este módulo |
|---|---|
| OIK-ADR-0017 | Ministérios, cargos e permissões. |
| OIK-ADR-0018 | Fronteira com Programação, rotinas e fuso. |
| OIK-ADR-0019 | Área do membro e avisos. |

## Observabilidade — o que o suporte deve saber

- **Eventos logados:** `escalas.lideranca.denied` (ministério, `capacidade`, `acesso_id` e `motivo`: `nao_lider`, `delegacao_ausente`, `fora_da_hierarquia` ou `sem_pessoa`); `escalas.cargo_criado`, `escalas.cargo_alterado` e `escalas.cargo_excluido`; `escalas.rotina.concluida` (com `duration_ms`) e `escalas.rotina.falhou` (com a classe do erro, sem a mensagem, que pode ter dado pessoal), ambos com organização e rotina.
- **Auditoria:** `ministerio.criado`, `ministerio.alterado`, `ministerio.desativado`, `ministerio.excluido`, `ministerio.cargo_ocupado` (na troca, com a Pessoa anterior e a nova) e `ministerio.cargo_desocupado`.

## Pontos em aberto / riscos conhecidos

- ⚠️ `podeMontar` hoje é igual a `lidera`: a delegação "criar escala" chega na T-09.
- ⚠️ Excluir ministério ainda não pede o nome (RN-15): a regra depende de haver escala (T-12).
- ⚠️ Mesclar fichas não leva cargos nem participação para a Pessoa mantida.
- ⚠️ A ocupação aceita Pessoa de outra igreja da mesma organização, como diz a RN-04.

## Changelog

| Data | Mudança | Origem (task/spec/adr) |
|---|---|---|
| 2026-12-15 | Ministérios, hierarquia, cargos, ocupantes e membros; Contract `LiderancaDeMinisterio` e middleware `AutorizarLideranca`. | OIK-SPEC-0006 T-07 |
| 2026-12-10 | Criação do módulo: provider por varredura e rotinas por organização. | OIK-SPEC-0006 T-04 |
