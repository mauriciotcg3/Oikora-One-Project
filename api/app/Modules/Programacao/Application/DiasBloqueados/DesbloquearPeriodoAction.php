<?php

namespace App\Modules\Programacao\Application\DiasBloqueados;

use App\Modules\Auditoria\Application\AuditaCom;
use App\Modules\Auditoria\Application\Auditoria;
use App\Modules\Auditoria\Domain\EventoAuditoria;
use App\Modules\Autorizacao\Application\RequerPermissao;
use App\Modules\Autorizacao\Contracts\AlcanceAtual;
use App\Modules\Autorizacao\Domain\Permissao;
use App\Modules\Programacao\Application\Resultado;
use Illuminate\Support\Facades\Log;

/** Libera o período. Não recria os cultos cancelados (RN-16; BR-012). */
#[RequerPermissao(Permissao::ProgramacaoGerir)]
#[RequerPermissao(Permissao::ProgramacaoBloqueiosTodas)]
#[AuditaCom(EventoAuditoria::DiaDesbloqueado)]
final readonly class DesbloquearPeriodoAction
{
    public function __construct(
        private AlcanceAtual $alcance,
        private DiasBloqueados $bloqueios,
        private Auditoria $auditoria,
    ) {}

    public function executar(string $bloqueioUuid): Resultado
    {
        $igrejas = $this->alcance->igrejasCom(Permissao::ProgramacaoGerir);
        $podeTodas = $this->alcance->temNaOrganizacao(Permissao::ProgramacaoBloqueiosTodas);
        $bloqueio = $igrejas === [] && ! $podeTodas ? null : $this->bloqueios->porUuid($bloqueioUuid);

        if (($igrejas === [] && ! $podeTodas) || ($bloqueio !== null && $bloqueio->igrejaId === null && ! $podeTodas)) {
            Log::info('authz.denied', ['permissao' => ($bloqueio === null ? Permissao::ProgramacaoGerir : Permissao::ProgramacaoBloqueiosTodas)->value]);

            return Resultado::negado();
        }
        if ($bloqueio === null || ($bloqueio->igrejaId !== null && ! in_array($bloqueio->igrejaId, $igrejas, true))) {
            return Resultado::falha(404, 'bloqueio_inexistente');
        }

        $ator = $this->alcance->ator();
        $this->bloqueios->excluir($bloqueio->id);
        $this->auditoria->registrar(
            evento: EventoAuditoria::DiaDesbloqueado,
            organizacaoId: $ator->organizacaoId,
            alvoTipo: 'dia_bloqueado',
            alvoId: $bloqueio->uuid,
            acessoId: $ator->acessoId,
            contaId: $ator->contaId,
            igrejaId: $bloqueio->igrejaId,
            metadados: ['inicio' => $bloqueio->inicio, 'fim' => $bloqueio->fim, 'todas_as_igrejas' => $bloqueio->igrejaId === null],
        );

        return Resultado::ok(status: 204);
    }
}
