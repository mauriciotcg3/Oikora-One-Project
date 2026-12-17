# Módulo: Programação

**Última atualização:** 2026-12-17
**Arquivos principais:** `api/app/Modules/Programacao/**`; `api/app/Shared/Modulos/**`; `api/app/Shared/Rotinas/**`

## Visão geral

Cultos e eventos da igreja, programação fixa com geração mensal, dias sem culto, feriados nacionais e a agenda do mês.

## Regras de negócio ativas

| ID | Regra | Onde está implementada | Origem |
|---|---|---|---|
| FR-013 | Com `programacao.gerir` na igreja, a secretaria cria, altera e cancela cultos (`culto`, `reuniao`, `evento`, `especial`). Culto de outra igreja é 404. O culto não troca de igreja. | `Application/Cultos/*` | OIK-SPEC-0006 T-06 |
| — | Excluir um culto é cancelar: ele sai da agenda, mas a linha fica para o histórico das escalas. | `Application/Cultos/Cancelamento.php` | OIK-SPEC-0006 T-06 |
| RN-16 | Dias sem culto: até 62 dias, contando as duas pontas. Culto em dia bloqueado é recusado, ao criar e ao mudar a data (`dia_bloqueado`). Todas as igrejas só com `programacao.bloqueios.todas`. | `Domain/PeriodoSemCulto.php`; `Application/DiasBloqueados/*` | OIK-SPEC-0006 T-06 |
| RN-16 | Bloquear período com cultos pede confirmação (409 `cultos_no_periodo`, com a lista). Confirmado, cancela cada um. Desbloquear não recria. | `Application/DiasBloqueados/BloquearPeriodoAction.php` | OIK-SPEC-0006 T-06; BR-012 |
| — | Uma mudança de agenda por vez em cada organização, para um culto não entrar num dia que está sendo bloqueado. | `DiasBloqueadosPostgres::travarAgenda` | OIK-SPEC-0006 T-06 |
| RN-17 | Programação fixa: dia da semana, início, fim opcional, tipo e recorrência (toda semana, ou semanas do mês de 1 a 5 e "última"). O dia de geração vai de 1 a 28. A programação não troca de igreja; inativa não gera. | `Domain/ProgramacaoFixa/Recorrencia.php`; `Application/ProgramacaoFixa/CriarProgramacao.php`; `AlterarProgramacao.php` | OIK-SPEC-0006 T-08 |
| RN-17 | A partir do dia de geração, no fuso da organização, a rotina cria os cultos do mês seguinte, uma vez por programação e mês. Se o agendador falhou no dia, o próximo ciclo recupera. | `Infrastructure/Rotinas/GerarCultosDoMes.php`; tabela `programacao_geracoes` | OIK-SPEC-0006 T-08 |
| RN-17 | Prévia, "gerar agora" e rotina usam o mesmo cálculo: pula dia sem culto e não repete culto de mesma igreja, data, início e título. Culto cancelado não volta. No "gerar agora" a pessoa desmarca datas. Mês passado é recusado (`mes_passado`). | `Application/ProgramacaoFixa/GeracaoDeCultos.php` | OIK-SPEC-0006 T-08 |
| — | Feriados nacionais são calculados, fixos e móveis a partir da Páscoa. Só informam: não impedem culto. | `Domain/Feriados.php` | OIK-ADR-0018 §1 |
| RN-23 | As rotinas rodam uma vez por organização disponível, com o contexto de RLS dela e a hora no fuso dela. | `Infrastructure/Console/RodarRotinas`; `RodarRotinaDaOrganizacao` | OIK-SPEC-0006 T-04; OIK-ADR-0018 §5 |
| — | A falha de uma rotina desfaz só o que ela gravou, vai para o log e não impede as demais; o próximo ciclo tenta de novo. | `RodarRotinaDaOrganizacao` | OIK-SPEC-0006 T-04 |
| — | Programação não conhece Escalas; usa só os Contracts de Organização, Avisos, Auditoria, Autorização e Identidade. | `tests/Arquitetura/FronteirasEscalasTest.php` | OIK-ADR-0018 §3 |

## Interfaces / contratos expostos

- `programacao:rotinas`: comando agregador, agendado todo dia às 5h em `api/routes/console.php`; distribui um job por organização e rotina.
- `Infrastructure/Rotina`: interface `executar(int $organizacaoId, CarbonImmutable $agora)`. A rotina precisa ser idempotente.
- **Painel (`/api/v1/painel`):** `GET /cultos?mes=&igreja=`, `POST /cultos`, `PUT|DELETE /cultos/{id}`, `GET /agenda?mes=&igreja=` (cultos, feriados e bloqueios), `GET /dias-bloqueados` (em vigor e futuros), `POST /dias-bloqueados` (`igreja` null = todas; `confirmar`), `DELETE /dias-bloqueados/{id}`.
- **Programação fixa (`/api/v1/painel`, com `programacao.gerir`):** `GET|POST /programacoes-fixas`, `PUT /programacoes-fixas/{id}`, `GET /programacoes-fixas/previa?mes=&igreja=` (cada data com a situação `novo`, `existente`, `cancelado` ou `dia_bloqueado`) e `POST /programacoes-fixas/gerar` (`mes`, `igreja`, `desmarcados`), que responde `criados`.
- **Contract `Cultos`:** `porId`, `porUuid` (também o cancelado), `doMes(igrejas, mês)` e `doDia(data)`.
- **Eventos (`Contracts/Eventos`), depois do commit:** `CultoCancelado` (culto) e `CultoAlterado` (antes e depois), este só quando muda data, início ou fim. Quem ouve abre o próprio contexto da organização.

### Onde criar arquivos novos

`ProgramacaoServiceProvider` descobre tudo por varredura (`ModuloServiceProvider`); task nova só edita o provider para ligar uma interface à implementação.

| O quê | Onde |
|---|---|
| Rotas do painel (`/api/v1/painel`) | `Presentation/rotas-painel*.php` ou `Presentation/<Assunto>/rotas-painel*.php` |
| Rotas do membro (`/api/v1/membro`) | `Presentation/rotas-membro*.php` ou `Presentation/<Assunto>/rotas-membro*.php` |
| Ouvintes | `Application/<Assunto>/Reacoes/*.php`; o fato é o tipo do primeiro parâmetro de `handle` |
| Rotinas | `Infrastructure/Rotinas/*.php` ou `Infrastructure/<Assunto>/Rotinas/*.php` |
| Migrations | `Infrastructure/Database/Migrations` |

## Dependências

- **Depende de:** Contracts `ConsultaOrganizacoes` (fuso) e `CatalogoIgrejas` (Organização), `AlcanceAtual` (Autorização), `Auditoria` e Tenancy/RLS.
- **É usado por:** Escalas, pelo Contract `Cultos` e pelos eventos, a partir da W4.

## Decisões arquiteturais relevantes

| ADR | Como afeta este módulo |
|---|---|
| OIK-ADR-0018 | Fronteira com Escalas, rotinas e fuso. |

## Observabilidade — o que o suporte deve saber

- **Programação fixa:** `programacao.fixa_criada`, `programacao.fixa_alterada` e `programacao.cultos_gerados` (organização, mês, `criados` e `pulados`).
- **Eventos logados:** `programacao.culto_criado`, `programacao.culto_alterado` (com `mudou_horario`) e `programacao.culto_cancelado` (com `motivo`: `exclusao` ou `dia_sem_culto`), com culto, igreja e data; `programacao.rotina.concluida` (com `duration_ms`) e `programacao.rotina.falhou` (com a classe do erro, sem a mensagem, que pode ter dado pessoal), ambos com organização e rotina.
- **Auditoria:** `culto.cancelado` (com `dia_bloqueado_id` quando veio de um bloqueio), `programacao.dia_bloqueado` e `programacao.dia_desbloqueado`. Criar e alterar culto ficam só no log.

## Pontos em aberto / riscos conhecidos

- ⚠️ Cancelar ou alterar um culto ainda não mexe em escalas nem avisa ninguém: os eventos saem, e quem reage é a T-18.
- ⚠️ Alterar ou desativar uma programação não mexe nos cultos que ela já gerou.
- ⚠️ `programacao_geracoes` é por programação e mês, não por igreja e mês como no plano §2: assim, programação criada depois da geração do mês ainda gera, e cada uma segue o próprio dia.
- ⚠️ Culto que passa da meia-noite não cabe: o fim precisa ser depois do início, no mesmo dia.

## Changelog

| Data | Mudança | Origem (task/spec/adr) |
|---|---|---|
| 2026-12-17 | Programação fixa, prévia, geração sob pedido e rotina mensal. | OIK-SPEC-0006 T-08 |
| 2026-12-15 | Cultos, dias sem culto, feriados e agenda do mês; Contract `Cultos` e eventos `CultoCancelado` e `CultoAlterado`. | OIK-SPEC-0006 T-06 |
| 2026-12-10 | Criação do módulo: provider por varredura e rotinas por organização. | OIK-SPEC-0006 T-04 |
