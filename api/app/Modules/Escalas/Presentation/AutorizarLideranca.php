<?php

namespace App\Modules\Escalas\Presentation;

use App\Modules\Escalas\Contracts\LiderancaDeMinisterio;
use App\Modules\Identidade\Contracts\AcessoDeMembro;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Porta das rotas do líder, com `{ministerio}` na rota: `AutorizarLideranca::class.':lidera'` ou `':monta'`.
 * Nega com 403 `nao_lidera` sem dizer se o ministério existe; o motivo vai só para o log (OIK-ADR-0017). Quem
 * monta a escala por delegação já sabe do ministério e recebe `capacidade_de_lider` (RN-06).
 */
final readonly class AutorizarLideranca
{
    public function __construct(
        private LiderancaDeMinisterio $lideranca,
        private AcessoDeMembro $membros,
    ) {}

    public function handle(Request $request, Closure $next, string $capacidade = 'lidera'): Response
    {
        $ministerio = $request->route('ministerio');
        $permitidos = $capacidade === 'monta' ? $this->lideranca->ministeriosQuePodeMontar() : $this->lideranca->ministeriosLiderados();
        if (in_array($ministerio, $permitidos, true)) {
            return $next($request);
        }

        $delegado = $capacidade !== 'monta' && in_array($ministerio, $this->lideranca->ministeriosQuePodeMontar(), true);
        $membro = $this->membros->daSessao();
        Log::info('escalas.lideranca.denied', [
            'entity' => 'ministerio',
            'entity_id' => is_string($ministerio) ? $ministerio : null,
            'capacidade' => $capacidade,
            'motivo' => match (true) {
                $membro === null => 'sem_pessoa',
                $delegado => 'capacidade_de_lider',
                $permitidos !== [] => 'fora_da_hierarquia',
                $capacidade === 'monta' => 'delegacao_ausente',
                default => 'nao_lider',
            },
            'acesso_id' => $membro?->acessoId,
        ]);

        return new JsonResponse(['codigo' => $delegado ? 'capacidade_de_lider' : 'nao_lidera'], 403);
    }
}
