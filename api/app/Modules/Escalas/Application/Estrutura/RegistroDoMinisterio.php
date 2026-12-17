<?php

namespace App\Modules\Escalas\Application\Estrutura;

use App\Modules\Auditoria\Application\Auditoria;
use App\Modules\Auditoria\Domain\EventoAuditoria;
use App\Modules\Autorizacao\Contracts\AlcanceAtual;
use App\Modules\Escalas\Application\Estrutura\Ministerios\Ministerio;
use App\Modules\Identidade\Contracts\AcessoDeMembro;
use Illuminate\Support\Facades\Log;

/** Auditoria e log das mudanças no ministério, em nome de quem está no painel ou do líder na área do membro. */
final readonly class RegistroDoMinisterio
{
    public function __construct(
        private AlcanceAtual $alcance,
        private AcessoDeMembro $membros,
        private Auditoria $auditoria,
    ) {}

    /**
     * @param  array<string, bool|string|null>  $metadados
     * @param  list<string>  $campos
     */
    public function registrar(EventoAuditoria $evento, Ministerio $ministerio, array $metadados, array $campos = []): void
    {
        $membro = $this->alcance->definido() ? null : $this->membros->daSessao();
        $ator = $membro ?? $this->alcance->ator();
        $this->auditoria->registrar(
            evento: $evento,
            organizacaoId: $ator->organizacaoId,
            alvoTipo: 'ministerio',
            alvoId: $ministerio->uuid,
            acessoId: $ator->acessoId,
            contaId: $ator->contaId,
            igrejaId: $ministerio->igrejaId,
            campos: $campos,
            metadados: array_filter($metadados, static fn (mixed $valor): bool => $valor !== null),
            canal: $membro === null ? 'painel' : 'membro',
        );
        Log::info($evento->value, ['entity' => 'ministerio', 'entity_id' => $ministerio->uuid, 'status' => 'ok']);
    }
}
