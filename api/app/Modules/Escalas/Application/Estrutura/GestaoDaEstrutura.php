<?php

namespace App\Modules\Escalas\Application\Estrutura;

use App\Modules\Autorizacao\Contracts\AlcanceAtual;
use App\Modules\Autorizacao\Domain\Permissao;
use App\Modules\Escalas\Application\Estrutura\Cargos\Cargo;
use App\Modules\Escalas\Application\Estrutura\Cargos\Cargos;
use App\Modules\Escalas\Application\Estrutura\Ministerios\Ministerio;
use App\Modules\Escalas\Application\Estrutura\Ministerios\Ministerios;
use App\Modules\Escalas\Application\Resultado;
use Illuminate\Support\Facades\Log;

/**
 * O que a secretaria alcança com `ministerios.gerir` ou, nos membros, `ministerios.membros.gerir`: 403 sem a
 * permissão em nenhuma igreja; 404 para ministério ou cargo de igreja fora do alcance.
 */
final readonly class GestaoDaEstrutura
{
    public function __construct(
        private AlcanceAtual $alcance,
        private Ministerios $ministerios,
        private Cargos $cargos,
    ) {}

    /** @return Resultado|null a negação, ou null quando pode */
    public function negadoNaIgreja(int $igrejaId): ?Resultado
    {
        return $this->alcance->pode(Permissao::MinisteriosGerir, $igrejaId) ? null : $this->negar();
    }

    /** @return list<int>|Resultado */
    public function igrejas(Permissao $permissao = Permissao::MinisteriosGerir): array|Resultado
    {
        $igrejas = $this->alcance->igrejasCom($permissao);

        return $igrejas === [] ? $this->negar($permissao) : $igrejas;
    }

    public function ministerio(string $uuid, Permissao $permissao = Permissao::MinisteriosGerir): Ministerio|Resultado
    {
        $igrejas = $this->igrejas($permissao);
        if ($igrejas instanceof Resultado) {
            return $igrejas;
        }
        $ministerio = $this->ministerios->porUuid($uuid);

        return $ministerio !== null && in_array($ministerio->igrejaId, $igrejas, true)
            ? $ministerio
            : Resultado::falha(404, 'ministerio_inexistente');
    }

    /** @return array{Cargo, Ministerio}|Resultado */
    public function cargo(string $uuid): array|Resultado
    {
        $igrejas = $this->igrejas();
        if ($igrejas instanceof Resultado) {
            return $igrejas;
        }
        $cargo = $this->cargos->porUuid($uuid);
        $ministerio = $cargo === null ? null : $this->ministerios->porId($cargo->ministerioId);

        return $cargo !== null && $ministerio !== null && in_array($ministerio->igrejaId, $igrejas, true)
            ? [$cargo, $ministerio]
            : Resultado::falha(404, 'cargo_inexistente');
    }

    private function negar(Permissao $permissao = Permissao::MinisteriosGerir): Resultado
    {
        Log::info('authz.denied', ['permissao' => $permissao->value]);

        return Resultado::falha(403, 'authz.denied');
    }
}
