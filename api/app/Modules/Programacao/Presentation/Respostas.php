<?php

namespace App\Modules\Programacao\Presentation;

use App\Modules\Autorizacao\Contracts\AlcanceAtual;
use App\Modules\Autorizacao\Domain\Permissao;
use App\Modules\Organizacao\Contracts\CatalogoIgrejas;
use App\Modules\Programacao\Application\DiasBloqueados\Bloqueio;
use App\Modules\Programacao\Application\Resultado;
use App\Modules\Programacao\Contracts\Culto;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/** Formato das respostas da Programação e a igreja pedida pela tela. */
final readonly class Respostas
{
    public function __construct(
        private AlcanceAtual $alcance,
        private CatalogoIgrejas $igrejas,
    ) {}

    /** Id da igreja informada, ou 422 `igreja_inexistente`. */
    public function igreja(string $uuid): int
    {
        return $this->igrejas->igrejaPorUuid($uuid) ?? throw ValidationException::withMessages(['igreja' => 'igreja_inexistente']);
    }

    /**
     * Igrejas que a pessoa pode ver: a pedida ou todas as dela. Null quando não pode.
     *
     * @return list<int>|null
     */
    public function igrejasVisiveis(?string $uuid): ?array
    {
        $permitidas = $this->alcance->igrejasCom(Permissao::ProgramacaoGerir);
        $pedidas = $uuid === null ? $permitidas : array_values(array_intersect([$this->igreja($uuid)], $permitidas));

        if ($pedidas !== []) {
            return $pedidas;
        }
        Log::info('authz.denied', ['permissao' => Permissao::ProgramacaoGerir->value]);

        return null;
    }

    public function negado(): JsonResponse
    {
        return $this->recusa(Resultado::negado());
    }

    public function recusa(Resultado $resultado): JsonResponse
    {
        if ($resultado->erros !== []) {
            throw ValidationException::withMessages($resultado->erros);
        }

        return new JsonResponse(['codigo' => $resultado->codigo], $resultado->status);
    }

    /**
     * @param  list<Culto>  $cultos
     * @return list<array{uuid: string, igreja: array{uuid: string, nome: string}|null, titulo: string, tipo: string, data: string, inicio: string, fim: string|null, recado: string|null}>
     */
    public function cultos(array $cultos): array
    {
        $igrejas = $this->igrejas->resumo(array_values(array_unique(array_map(static fn (Culto $culto): int => $culto->igrejaId, $cultos))));

        return array_map(static fn (Culto $culto): array => [
            'uuid' => $culto->uuid,
            'igreja' => $igrejas[$culto->igrejaId] ?? null,
            'titulo' => $culto->titulo,
            'tipo' => $culto->tipo,
            'data' => $culto->data,
            'inicio' => $culto->inicio,
            'fim' => $culto->fim,
            'recado' => $culto->recado,
        ], $cultos);
    }

    /**
     * @param  list<Bloqueio>  $bloqueios
     * @return list<array{uuid: string, igreja: array{uuid: string, nome: string}|null, inicio: string, fim: string, motivo: string, acoes: list<string>}>
     */
    public function bloqueios(array $bloqueios): array
    {
        $igrejas = $this->igrejas->resumo(array_values(array_unique(array_filter(array_map(static fn (Bloqueio $bloqueio): ?int => $bloqueio->igrejaId, $bloqueios)))));

        return array_map(fn (Bloqueio $bloqueio): array => [
            'uuid' => $bloqueio->uuid,
            // Null: vale para todas as igrejas.
            'igreja' => $bloqueio->igrejaId === null ? null : ($igrejas[$bloqueio->igrejaId] ?? null),
            'inicio' => $bloqueio->inicio,
            'fim' => $bloqueio->fim,
            'motivo' => $bloqueio->motivo,
            'acoes' => $this->podeDesbloquear($bloqueio) ? ['desbloquear'] : [],
        ], $bloqueios);
    }

    private function podeDesbloquear(Bloqueio $bloqueio): bool
    {
        return $bloqueio->igrejaId === null
            ? $this->alcance->temNaOrganizacao(Permissao::ProgramacaoBloqueiosTodas)
            : $this->alcance->pode(Permissao::ProgramacaoGerir, $bloqueio->igrejaId);
    }
}
