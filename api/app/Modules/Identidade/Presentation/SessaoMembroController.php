<?php

namespace App\Modules\Identidade\Presentation;

use App\Modules\Identidade\Contracts\AcessoDeMembro;
use App\Modules\Organizacao\Contracts\ConsultaOrganizacoes;
use App\Modules\Pessoas\Contracts\ContatosDaPessoa;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class SessaoMembroController
{
    /**
     * Pessoa e organização de quem está na área do membro. Só ids públicos.
     */
    public function __invoke(AcessoDeMembro $acesso, ContatosDaPessoa $pessoas, ConsultaOrganizacoes $organizacoes): JsonResponse
    {
        $membro = $acesso->daSessao();
        $pessoa = $membro === null ? null : $pessoas->uuid($membro->pessoaId);

        // A Pessoa na lixeira não tem uuid público: nega, como sem acesso.
        if ($membro === null || $pessoa === null) {
            return response()->json(['codigo' => 'sem_acesso_membro'], Response::HTTP_FORBIDDEN);
        }

        return response()->json(['data' => [
            'pessoa' => ['id' => (string) $pessoa],
            'organizacao' => ['id' => $organizacoes->uuidDe($membro->organizacaoId)],
        ]]);
    }
}
