# ADRs do Oikora One

Registros de decisão de arquitetura (ADR) do produto. **Esta pasta é a fonte da
verdade**: para mudar uma decisão, edite o ADR aqui (ou crie um novo que o
substitua).

- Numeração do produto: `OIK-ADR-NNNN`, na ordem em que a decisão passa a valer.
- Cada ADR declara também o ID na governança de desenvolvimento com IA
  (`agentic-development-framework`, `docs/adr/`), onde existe um espelho gerado
  automaticamente — esse espelho nunca é editado à mão.
- Status: `Aceito` quando confirmado pelo responsável pelo produto.

| ID | Título | Status |
|---|---|---|
| [OIK-ADR-0001](0001-stack-base-e-topologia.md) | Stack base e topologia (PHP/Laravel como API + React) | Aceito |
| [OIK-ADR-0002](0002-banco-e-isolamento-multi-organizacao.md) | Banco de dados e isolamento multi-organização (PostgreSQL + RLS por organização) | Aceito |
| [OIK-ADR-0003](0003-identidade-autenticacao-e-sessao.md) | Identidade, autenticação e sessão (conta global + Sanctum cookie/token) | Aceito |
| [OIK-ADR-0004](0004-autorizacao-recurso-acao-escopo-e-dados-sensiveis.md) | Autorização recurso × ação × escopo e dados sensíveis (modelo próprio + criptografia de documentos e saúde) | Aceito |
| [OIK-ADR-0005](0005-auditoria-historico-e-operacoes-desfaziveis.md) | Auditoria, histórico e operações desfazíveis (LGPD) (módulo próprio de auditoria + snapshot para desfazer) | Aceito |
| [OIK-ADR-0006](0006-frontend-web.md) | Frontend web — painel e área do membro (SPA Vite com duas entradas + MUI) | Aceito |
| [OIK-ADR-0007](0007-app-nas-lojas.md) | App nas lojas — área do membro em React Native com Expo | Aceito |
| [OIK-ADR-0008](0008-assincrono-e-avisos-multicanal.md) | Assíncrono e avisos multicanal — módulo Avisos com caixa de saída no PostgreSQL | Aceito |
| [OIK-ADR-0009](0009-migracao-do-inchurch.md) | Migração do inChurch — módulo Migração com área de preparação e virada em lote | Aceito |
| [OIK-ADR-0010](0010-qualidade-ci-e-observabilidade.md) | Qualidade, CI e observabilidade — testes com PostgreSQL real, GitHub Actions e Grafana Cloud + Sentry | Aceito |
| [OIK-ADR-0011](0011-hospedagem-ambientes-e-backups.md) | Hospedagem, ambientes e backups — AWS São Paulo com VM Lightsail, RDS PostgreSQL 17 e Cloudflare | Aceito |
| [OIK-ADR-0012](0012-solicitacao-e-concessao-de-permissoes.md) | Solicitação e concessão temporária de permissões | Aceito |
| [OIK-ADR-0013](0013-execucao-da-spec-em-ondas.md) | Execução da spec em ondas | Aceito |
| [OIK-ADR-0014](0014-padrao-de-experiencia-da-interface.md) | Padrão de experiência da interface sobre MUI | Aceito |
| [OIK-ADR-0015](0015-registro-de-tentativas-recusadas-na-auditoria.md) | Registro de tentativas que falham na auditoria | Aceito |
| [OIK-ADR-0016](0016-rascunhos-de-jornada-no-servidor.md) | Rascunhos de jornada guiada no servidor | Aceito |
| [OIK-ADR-0017](0017-lideranca-de-ministerio-pelo-cargo.md) | Liderança de ministério pelo cargo, com delegação e hierarquia | Aceito |
| [OIK-ADR-0018](0018-modulos-programacao-e-escalas.md) | Módulos Programação e Escalas | Aceito |
| [OIK-ADR-0019](0019-escalas-na-area-do-membro.md) | Escala e painel do líder na área do membro (web), sem Web Push | Aceito |
| [OIK-ADR-0020](0020-anonimato-da-pesquisa-de-clima.md) | Anonimato da pesquisa de clima | Aceito |
