<?php

namespace App\Modules\Programacao\Application\Cultos;

use App\Modules\Auditoria\Application\Auditoria;
use App\Modules\Auditoria\Domain\EventoAuditoria;
use App\Modules\Autorizacao\Contracts\AlcanceAtual;
use App\Modules\Programacao\Contracts\Culto;
use App\Modules\Programacao\Contracts\Eventos\CultoCancelado;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * O cancelamento em si, igual para a exclusão direta e para o dia sem culto: marca, audita e publica
 * `CultoCancelado` depois do commit. O culto não é apagado, para as escalas guardarem o histórico.
 */
final readonly class Cancelamento
{
    public function __construct(
        private AlcanceAtual $alcance,
        private CadastroDeCultos $cultos,
        private Auditoria $auditoria,
    ) {}

    public function cancelar(Culto $culto, ?string $bloqueioUuid = null): void
    {
        $ator = $this->alcance->ator();
        $this->cultos->cancelar($culto->id);
        $this->auditoria->registrar(
            evento: EventoAuditoria::CultoCancelado,
            organizacaoId: $ator->organizacaoId,
            alvoTipo: 'culto',
            alvoId: $culto->uuid,
            acessoId: $ator->acessoId,
            contaId: $ator->contaId,
            igrejaId: $culto->igrejaId,
            metadados: ['data' => $culto->data, ...($bloqueioUuid === null ? [] : ['dia_bloqueado_id' => $bloqueioUuid])],
        );
        Log::info('programacao.culto_cancelado', [
            'entity' => 'culto', 'entity_id' => $culto->uuid, 'igreja_id' => $culto->igrejaId, 'data' => $culto->data,
            'motivo' => $bloqueioUuid === null ? 'exclusao' : 'dia_sem_culto',
        ]);

        $organizacaoId = $ator->organizacaoId;
        DB::afterCommit(static fn () => event(new CultoCancelado($organizacaoId, $culto)));
    }
}
