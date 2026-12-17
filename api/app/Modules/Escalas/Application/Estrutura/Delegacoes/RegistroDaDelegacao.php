<?php

namespace App\Modules\Escalas\Application\Estrutura\Delegacoes;

use App\Modules\Auditoria\Domain\EventoAuditoria;
use App\Modules\Avisos\Contracts\Referencia;
use App\Modules\Avisos\Domain\TipoAviso;
use App\Modules\Escalas\Application\Estrutura\AvisoAoMembro;
use App\Modules\Escalas\Application\Estrutura\Ministerios\Ministerio;
use App\Modules\Escalas\Application\Estrutura\RegistroDoMinisterio;
use App\Modules\Pessoas\Contracts\ContatosDaPessoa;

/** Aviso ao delegado e auditoria de cada concessão ou retirada. */
final readonly class RegistroDaDelegacao
{
    public function __construct(
        private ContatosDaPessoa $pessoas,
        private AvisoAoMembro $aviso,
        private RegistroDoMinisterio $registro,
    ) {}

    public function registrar(EventoAuditoria $evento, TipoAviso $aviso, Ministerio $ministerio, Delegacao $delegacao): void
    {
        $this->aviso->enviar($aviso, $delegacao->pessoaId, new Referencia('delegacao_escala', $delegacao->uuid));
        $this->registro->registrar($evento, $ministerio, [
            'ministerio_id' => $ministerio->uuid,
            'pessoa_id' => $this->pessoas->uuid($delegacao->pessoaId),
        ]);
    }
}
