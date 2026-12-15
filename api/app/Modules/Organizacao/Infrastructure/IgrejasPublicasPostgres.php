<?php

namespace App\Modules\Organizacao\Infrastructure;

use App\Modules\Organizacao\Contracts\IgrejasPublicas;
use Illuminate\Support\Facades\DB;

/** Pelas vias estreitas do banco: aqui ainda não há organização no contexto. */
final class IgrejasPublicasPostgres implements IgrejasPublicas
{
    private const LIMITE = 20;

    public function buscar(string $termo): array
    {
        /** @var list<object{igreja_uuid: string, igreja_nome: string, igreja_cidade: string|null}> $igrejas */
        $igrejas = DB::select('select * from organizacao_buscar_igrejas_publicas(?, ?)', [$termo, self::LIMITE]);

        return array_map(static fn (object $igreja): array => [
            'id' => $igreja->igreja_uuid,
            'nome' => $igreja->igreja_nome,
            'cidade' => $igreja->igreja_cidade,
        ], $igrejas);
    }

    public function localizar(string $uuid): ?array
    {
        /** @var object{igreja_id: int|string, organizacao_id: int|string, igreja_nome: string}|null $igreja */
        $igreja = DB::selectOne('select * from organizacao_localizar_igreja_publica(?)', [$uuid]);

        return $igreja === null ? null : [
            'id' => (int) $igreja->igreja_id,
            'organizacao_id' => (int) $igreja->organizacao_id,
            'nome' => $igreja->igreja_nome,
        ];
    }
}
