# Automação de revisão e merge de pull requests

Esta automação revisa cada novo PR e cada novo commit, limita correções automáticas e só
habilita o auto-merge nativo quando uma revisão limpa pertence ao SHA atual. Ela não substitui
as proteções da branch `main`: o GitHub continua responsável por aguardar os checks obrigatórios
antes do merge.

## Componentes

1. `disparar-revisao-pr.yml` recebe eventos `pull_request_target`, não faz checkout do PR e
   dispara a versão compilada e confiável do revisor na branch principal.
2. `revisao-automatica-pr.md` é a fonte `gh-aw`. O preflight congela número e SHA, classifica
   fork e arquivos protegidos e conta ciclos anteriores. O agente apenas lê e edita; comentários,
   reviews, push e dispatch passam pelos safe outputs.
3. `habilitar-auto-merge.yml` revalida o PR sem confiar na saída do agente. Ele exige PR interno,
   SHA atual, ausência de arquivos protegidos, nenhuma solicitação humana de mudanças pendente e
   review `COMMENTED` do GitHub Actions com o marcador limpo desse SHA. Só então marca o status
   obrigatório do commit como aprovado e habilita merge squash nativo para esse OID exato.

O revisor publica no máximo cinco achados, cada um com ID, severidade, localização, problema,
impacto, correção, aceite, teste e evidência. Um a cinco achados podem receber uma correção
estática, pequena e segura. O máximo é de dois pushes automáticos por PR; o commit resultante
sempre inicia outra revisão. Excesso de achados, terceiro ciclo, fork, arquivo protegido ou
correção ambígua são entregues ao autor.

## Preparação obrigatória

A automação permanece inoperante até que um mantenedor conclua todos os itens abaixo:

1. Adicionar `COPILOT_GITHUB_TOKEN` como secret do repositório, com a autorização necessária
   para o engine Copilot do `gh-aw` em repositório pessoal.
2. Adicionar um secret separado `GH_AW_PR_AUTOFIX_TOKEN`, com privilégio mínimo para gravar em
   branches de PR deste repositório. Esse token é usado somente pelo safe output de push.
3. Criar e instalar um GitHub App dedicado à automação, sem bypass de ruleset, com permissões
   mínimas de escrita em conteúdo, pull requests e commit statuses. Salvar o App ID na
   variável `OIKORA_AUTOMATION_APP_ID` e a chave privada no secret
   `OIKORA_AUTOMATION_APP_PRIVATE_KEY`. O App dedicado garante que o merge gere os eventos normais
   de `push`; não substitua esse token pelo `GITHUB_TOKEN` do workflow.
4. Habilitar **Allow auto-merge** nas configurações do repositório.
5. Proteger `main` com ruleset sem bypass para a automação, exigindo pull request, o status
   `revisao-automatica` emitido pelo GitHub App e os checks do
   workflow `CI`: `Partes alteradas`, `API (Pint, PHPStan, Pest, Deptrac)`,
   `Web (tsc, ESLint, Vitest, build, size-limit)` e `gitleaks`.
6. Fazer merge conjunto da fonte `.md`, do arquivo `.lock.yml` compilado e dos dois workflows
   tradicionais. A fonte e o lock devem permanecer sincronizados em toda alteração futura.

Não reutilize o token do engine para escrita na branch. Não conceda acesso a forks. Não permita
que o bot ignore rulesets ou faça push na `main`.

## Arquivos protegidos

Mudanças em workflows, governança, infraestrutura, variáveis de ambiente, Docker/Compose,
manifests e locks de dependência (inclusive `web` e `packages/api-contrato`), configuração,
bootstrap e migrations globais ou de módulos da API, OpenAPI e contrato gerado podem ser
revisadas, mas nunca corrigidas ou mescladas automaticamente. Renomes também verificam o caminho
anterior. A lista executável
fica duplicada nos preflights do revisor e do auto-merge; qualquer mudança nela deve ser aplicada
e revisada nos dois lugares.

## Validação e operação assistida

Antes de ativar, compile e valide localmente:

```bash
gh aw compile revisao-automatica-pr --strict
gh aw validate
gh aw lint
git diff --check
```

Depois do merge e da configuração do repositório, abra PRs de ensaio para estes cenários:

- revisão limpa no SHA atual, com CI pendente e posterior merge automático;
- até cinco achados corrigíveis, novo commit e nova revisão;
- mais de cinco achados;
- terceiro ciclo de correção;
- PR de fork;
- mudança em arquivo protegido;
- dispatch com SHA obsoleto.
- auto-merge habilitado no SHA A seguido de push do SHA B antes do merge;
- `CHANGES_REQUESTED` humano pendente apesar de revisão automática limpa;
- merge de ensaio pelo GitHub App, confirmando a execução do CI disparado por `push` na `main`.

Confirme que apenas o primeiro cenário chega ao auto-merge, que o segundo só chega após uma
revisão limpa do novo SHA e que os demais terminam com orientação clara ao autor. No cenário
A/B, o status de B deve ficar pendente, a autorização de A deve ser desabilitada e B não pode ser
mesclado antes de receber uma revisão limpa própria.

## Desativação e recuperação

Para interromper imediatamente novos ciclos, desabilite `Disparar revisão automática de PR` no
GitHub Actions. Para impedir merges, desabilite **Allow auto-merge** ou o workflow
`Habilitar auto-merge`. Revogue os secrets de autofix e a chave do GitHub App se houver suspeita
de exposição. Execuções antigas
falham fechadas porque preflight e auto-merge revalidam o SHA e o estado do PR.
