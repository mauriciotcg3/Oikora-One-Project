<?php

namespace App\Modules\Programacao\Infrastructure;

use App\Modules\Programacao\Application\Cultos\CadastroDeCultos;
use App\Modules\Programacao\Application\Cultos\DadosDoCulto;
use App\Modules\Programacao\Contracts\Culto;
use App\Modules\Programacao\Contracts\Cultos;
use DateTimeImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

final class CultosPostgres implements CadastroDeCultos, Cultos
{
    private const COLUNAS = ['id', 'uuid', 'igreja_id', 'titulo', 'tipo', 'data', 'inicio', 'fim', 'recado', 'cancelado_em'];

    public function criar(int $organizacaoId, int $igrejaId, DadosDoCulto $dados): Culto
    {
        $uuid = (string) Str::uuid();
        $id = (int) DB::table('cultos')->insertGetId([
            'uuid' => $uuid,
            'organizacao_id' => $organizacaoId,
            'igreja_id' => $igrejaId,
            ...$this->colunas($dados),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $this->montar($id, $uuid, $igrejaId, $dados);
    }

    public function bloquear(string $uuid): ?Culto
    {
        return $this->um($this->ativos()->where('uuid', $uuid)->lockForUpdate());
    }

    public function alterar(Culto $culto, DadosDoCulto $dados): Culto
    {
        DB::table('cultos')->where('id', $culto->id)->update([...$this->colunas($dados), 'updated_at' => now()]);

        return $this->montar($culto->id, $culto->uuid, $culto->igrejaId, $dados);
    }

    public function cancelar(int $id): void
    {
        DB::table('cultos')->where('id', $id)->update(['cancelado_em' => now(), 'updated_at' => now()]);
    }

    public function noPeriodo(?int $igrejaId, string $inicio, string $fim): array
    {
        return $this->lista($this->ativos()
            ->when($igrejaId !== null, static fn (Builder $consulta): Builder => $consulta->where('igreja_id', $igrejaId))
            ->whereBetween('data', [$inicio, $fim])
            ->lockForUpdate());
    }

    public function porId(int $id): ?Culto
    {
        return $this->um(DB::table('cultos')->where('id', $id));
    }

    public function porUuid(string $uuid): ?Culto
    {
        return $this->um(DB::table('cultos')->where('uuid', $uuid));
    }

    public function doMes(array $igrejaIds, string $mes): array
    {
        $primeiro = new DateTimeImmutable("{$mes}-01");

        return $this->lista($this->ativos()
            ->whereIn('igreja_id', $igrejaIds)
            ->whereBetween('data', [$primeiro->format('Y-m-d'), $primeiro->format('Y-m-t')]));
    }

    public function doDia(string $data): array
    {
        return $this->lista($this->ativos()->where('data', $data));
    }

    private function ativos(): Builder
    {
        return DB::table('cultos')->whereNull('cancelado_em');
    }

    private function um(Builder $consulta): ?Culto
    {
        $linha = $consulta->first(self::COLUNAS);

        return $linha === null ? null : $this->lido($linha);
    }

    /** @return list<Culto> */
    private function lista(Builder $consulta): array
    {
        return array_values($consulta->orderBy('data')->orderBy('inicio')->orderBy('id')->get(self::COLUNAS)->map($this->lido(...))->all());
    }

    /** @return array<string, string|null> */
    private function colunas(DadosDoCulto $dados): array
    {
        return [
            'titulo' => $dados->titulo,
            'tipo' => $dados->tipo->value,
            'data' => $dados->data,
            'inicio' => $dados->inicio,
            'fim' => $dados->fim,
            'recado' => $dados->recado,
        ];
    }

    private function montar(int $id, string $uuid, int $igrejaId, DadosDoCulto $dados): Culto
    {
        return new Culto($id, $uuid, $igrejaId, $dados->titulo, $dados->tipo->value, $dados->data, $dados->inicio, $dados->fim, $dados->recado, false);
    }

    private function lido(stdClass $linha): Culto
    {
        return new Culto(
            id: (int) $linha->id,
            uuid: (string) $linha->uuid,
            igrejaId: (int) $linha->igreja_id,
            titulo: (string) $linha->titulo,
            tipo: (string) $linha->tipo,
            data: (string) $linha->data,
            inicio: substr((string) $linha->inicio, 0, 5),
            fim: $linha->fim === null ? null : substr((string) $linha->fim, 0, 5),
            recado: $linha->recado === null ? null : (string) $linha->recado,
            cancelado: $linha->cancelado_em !== null,
        );
    }
}
