<?php

namespace App\Shared\Rotinas;

use App\Shared\Tenancy\Jobs\ContextoOrganizacaoJob;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Uma rotina de um módulo numa organização (OIK-ADR-0008 §5; OIK-ADR-0018 §5). A falha desfaz só o que a
 * rotina gravou, vai para o log e não é repetida: o próximo ciclo do agendador tenta de novo.
 */
final class RodarRotinaDaOrganizacao implements ShouldQueue
{
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 1;

    /** @param  class-string<Rotina>  $rotina */
    public function __construct(
        public readonly string $modulo,
        public readonly string $rotina,
        public readonly int $organizacao_id,
        public readonly string $fuso,
    ) {
        $this->onQueue('default');
    }

    /** @return list<object> */
    public function middleware(): array
    {
        return [new ContextoOrganizacaoJob];
    }

    public function handle(): void
    {
        $inicio = microtime(true);
        $contexto = [
            'entity' => 'organizacao',
            'organizacao_id' => $this->organizacao_id,
            'rotina' => class_basename($this->rotina),
        ];

        try {
            // Dentro da transação do contexto, vira savepoint: só esta rotina é desfeita.
            DB::transaction(fn () => app($this->rotina)->executar($this->organizacao_id, CarbonImmutable::now($this->fuso)));
        } catch (Throwable $erro) {
            // Só a classe do erro: a mensagem pode ter dado pessoal.
            Log::error("{$this->modulo}.rotina.falhou", [...$contexto, 'status' => 'failure', 'error' => $erro::class]);

            return;
        }

        Log::info("{$this->modulo}.rotina.concluida", [
            ...$contexto,
            'status' => 'success',
            'duration_ms' => (int) round((microtime(true) - $inicio) * 1000),
        ]);
    }
}
