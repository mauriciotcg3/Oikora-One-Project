<?php

namespace App\Modules\Escalas\Application\Estrutura;

use App\Modules\Avisos\Contracts\Avisos;
use App\Modules\Avisos\Contracts\Destinatario;
use App\Modules\Avisos\Contracts\Referencia;
use App\Modules\Avisos\Domain\TipoAviso;
use App\Modules\Identidade\Contracts\AcessosDaOrganizacao;

/** Aviso sobre cargo ou delegação. Quem não tem acesso ativo não recebe: não há área do membro para abrir. */
final readonly class AvisoAoMembro
{
    public function __construct(
        private AcessosDaOrganizacao $acessos,
        private Avisos $avisos,
    ) {}

    public function enviar(TipoAviso $tipo, int $pessoaId, Referencia $referencia, ?string $destino = null): void
    {
        $acessoId = $this->acessos->ativoDaPessoa($pessoaId);
        $contaId = $acessoId === null ? null : ($this->acessos->contasAtivas([$acessoId])[$acessoId] ?? null);
        if ($contaId !== null) {
            $this->avisos->registrar($tipo, [Destinatario::conta($contaId, $pessoaId, $destino)], $referencia);
        }
    }
}
