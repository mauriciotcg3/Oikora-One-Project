# Módulo: Escalas

**Última atualização:** 2026-12-10
**Arquivos principais:** `api/app/Modules/Escalas/**`; `api/app/Shared/Modulos/**`; `api/app/Shared/Rotinas/**`

## Visão geral

Montagem, publicação e resposta das escalas de voluntários, e a estrutura de ministérios. Nesta onda existe só o esqueleto.

## Regras de negócio ativas

| ID | Regra | Onde está implementada | Origem |
|---|---|---|---|
| RN-23 | As rotinas rodam uma vez por organização disponível, com o contexto de RLS dela e a hora no fuso dela. | `Infrastructure/Console/RodarRotinas`; `RodarRotinaDaOrganizacao` | OIK-SPEC-0006 T-04; OIK-ADR-0018 §5 |
| — | A falha de uma rotina desfaz só o que ela gravou, vai para o log e não impede as demais; o próximo ciclo tenta de novo. | `RodarRotinaDaOrganizacao` | OIK-SPEC-0006 T-04 |
| — | Escalas só usa os Contracts de Programação, Pessoas, Organização, Avisos, Auditoria, Autorização e Identidade; nenhum módulo entra em Escalas fora de `Contracts`. | `tests/Arquitetura/FronteirasEscalasTest.php` | OIK-ADR-0018 §3 |

## Interfaces / contratos expostos

- `escalas:rotinas`: comando agregador, agendado a cada 15 minutos em `api/routes/console.php`; distribui um job por organização e rotina.
- `Infrastructure/Rotina`: interface `executar(int $organizacaoId, CarbonImmutable $agora)`. A rotina precisa ser idempotente.
- Nenhuma rota ou Contract ainda.

### Onde criar arquivos novos

`EscalasServiceProvider` descobre tudo por varredura (`ModuloServiceProvider`); task nova não edita o provider.

| O quê | Onde |
|---|---|
| Rotas do painel (`/api/v1/painel`) | `Presentation/rotas-painel*.php` ou `Presentation/<Assunto>/rotas-painel*.php` |
| Rotas do membro (`/api/v1/membro`) | `Presentation/rotas-membro*.php` ou `Presentation/<Assunto>/rotas-membro*.php` |
| Ouvintes | `Application/<Assunto>/Reacoes/*.php`; o fato é o tipo do primeiro parâmetro de `handle` |
| Rotinas | `Infrastructure/Rotinas/*.php` ou `Infrastructure/<Assunto>/Rotinas/*.php` |
| Migrations | `Infrastructure/Database/Migrations` |

## Dependências

- **Depende de:** Contract `ConsultaOrganizacoes` (Organização) e Tenancy/RLS.
- **É usado por:** nenhum módulo ainda.

## Decisões arquiteturais relevantes

| ADR | Como afeta este módulo |
|---|---|
| OIK-ADR-0017 | Ministérios, cargos e permissões. |
| OIK-ADR-0018 | Fronteira com Programação, rotinas e fuso. |
| OIK-ADR-0019 | Área do membro e avisos. |

## Observabilidade — o que o suporte deve saber

- **Eventos logados:** `escalas.rotina.concluida` (com `duration_ms`) e `escalas.rotina.falhou` (com a classe do erro, sem a mensagem, que pode ter dado pessoal), ambos com organização e rotina.

## Pontos em aberto / riscos conhecidos

- O módulo só tem o esqueleto: o domínio chega a partir da W2 da OIK-SPEC-0006.

## Changelog

| Data | Mudança | Origem (task/spec/adr) |
|---|---|---|
| 2026-12-10 | Criação do módulo: provider por varredura e rotinas por organização. | OIK-SPEC-0006 T-04 |
