<?php

namespace App\Modules\Identidade\Presentation;

use App\Modules\Identidade\Application\AcessosDaConta;
use App\Modules\Identidade\Application\OrganizacaoDaConta;
use App\Modules\Identidade\Application\SessaoDoPainel;
use App\Modules\Identidade\Contracts\AcessoDeMembro;
use App\Shared\Tenancy\Http\ContextoOrganizacao;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Grupo `membro` (OIK-ADR-0019 §2; RN-07): abre o contexto da organização ativa e só deixa passar a conta
 * com acesso ativo nela, conferido a cada pedido (OIK-ADR-0003 §11). Não exige papel nem elevação. Quem não
 * tem acesso recebe sempre `sem_acesso_membro`, que leva a tela ao pedido de vínculo.
 */
final readonly class AtorMembro
{
    public function __construct(
        private ContextoOrganizacao $contexto,
        private AcessosDaConta $acessos,
        private AcessoDeMembro $membro,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $resposta = $this->semAcessoNaOrganizacaoAtiva($request)
            ? $this->recusar()
            : $this->contexto->handle($request, fn (Request $pedido): Response => $this->membro->daSessao() === null
                ? $this->recusar()
                : $next($pedido));

        // A rota e o `X-Cliente` saem no log pela correlação (OIK-ADR-0019, Observabilidade).
        Log::info('membro.requisicao', [
            'entity' => 'rota',
            'entity_id' => $request->route()?->uri(),
            'status' => $resposta->getStatusCode(),
        ]);

        return $resposta;
    }

    /** Sem acesso nenhum, ou o acesso da organização guardada na sessão foi revogado. */
    private function semAcessoNaOrganizacaoAtiva(Request $request): bool
    {
        $ativas = array_map(
            static fn (OrganizacaoDaConta $organizacao): int => $organizacao->id,
            $this->acessos->organizacoes((int) $request->user()?->getAuthIdentifier()),
        );
        $guardada = SessaoDoPainel::organizacao($request->session());

        if ($guardada === null) {
            return $ativas === [];
        }

        if (in_array($guardada, $ativas, true)) {
            return false;
        }

        // Mesmo com acesso em outra organização, este pedido é negado; o próximo escolhe de novo.
        SessaoDoPainel::esquecerOrganizacao($request->session());

        return true;
    }

    private function recusar(): JsonResponse
    {
        Log::info('membro.acesso_negado', ['entity' => 'acesso', 'status' => 'negado', 'motivo' => 'sem_acesso_membro']);

        return new JsonResponse(
            ['codigo' => 'sem_acesso_membro', 'message' => 'Você ainda não está vinculado a uma igreja.'],
            Response::HTTP_FORBIDDEN,
        );
    }
}
