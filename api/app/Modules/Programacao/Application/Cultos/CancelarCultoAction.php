<?php

namespace App\Modules\Programacao\Application\Cultos;

use App\Modules\Auditoria\Application\AuditaCom;
use App\Modules\Auditoria\Domain\EventoAuditoria;
use App\Modules\Autorizacao\Application\RequerPermissao;
use App\Modules\Autorizacao\Contracts\AlcanceAtual;
use App\Modules\Autorizacao\Domain\Permissao;
use App\Modules\Programacao\Application\Resultado;
use Illuminate\Support\Facades\Log;

#[RequerPermissao(Permissao::ProgramacaoGerir)]
#[AuditaCom(EventoAuditoria::CultoCancelado)]
final readonly class CancelarCultoAction
{
    public function __construct(
        private AlcanceAtual $alcance,
        private CadastroDeCultos $cultos,
        private Cancelamento $cancelamento,
    ) {}

    public function executar(string $cultoUuid): Resultado
    {
        $igrejas = $this->alcance->igrejasCom(Permissao::ProgramacaoGerir);
        if ($igrejas === []) {
            Log::info('authz.denied', ['permissao' => Permissao::ProgramacaoGerir->value]);

            return Resultado::negado();
        }

        $culto = $this->cultos->bloquear($cultoUuid);
        if ($culto === null || ! in_array($culto->igrejaId, $igrejas, true)) {
            return Resultado::falha(404, 'culto_inexistente');
        }

        $this->cancelamento->cancelar($culto);

        return Resultado::ok(status: 204);
    }
}
