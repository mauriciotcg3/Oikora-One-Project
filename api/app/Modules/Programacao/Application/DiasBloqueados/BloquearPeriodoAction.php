<?php

namespace App\Modules\Programacao\Application\DiasBloqueados;

use App\Modules\Auditoria\Application\AuditaCom;
use App\Modules\Auditoria\Application\Auditoria;
use App\Modules\Auditoria\Domain\EventoAuditoria;
use App\Modules\Autorizacao\Application\RequerPermissao;
use App\Modules\Autorizacao\Contracts\AlcanceAtual;
use App\Modules\Autorizacao\Domain\Permissao;
use App\Modules\Programacao\Application\Cultos\CadastroDeCultos;
use App\Modules\Programacao\Application\Cultos\Cancelamento;
use App\Modules\Programacao\Application\Resultado;
use App\Modules\Programacao\Domain\PeriodoSemCulto;
use Illuminate\Support\Facades\Log;

/**
 * Dias sem culto (RN-16): até 62 dias, de uma igreja ou de todas (só com `programacao.bloqueios.todas`).
 * Se já houver culto, pede confirmação com a lista; confirmado, cancela cada um.
 */
#[RequerPermissao(Permissao::ProgramacaoGerir)]
#[RequerPermissao(Permissao::ProgramacaoBloqueiosTodas)]
#[AuditaCom(EventoAuditoria::DiaBloqueado)]
final readonly class BloquearPeriodoAction
{
    public function __construct(
        private AlcanceAtual $alcance,
        private DiasBloqueados $bloqueios,
        private CadastroDeCultos $cultos,
        private Cancelamento $cancelamento,
        private Auditoria $auditoria,
    ) {}

    /** @param  int|null  $igrejaId  null: todas as igrejas */
    public function executar(?int $igrejaId, PeriodoSemCulto $periodo, string $motivo, bool $confirmado): Resultado
    {
        $permissao = $igrejaId === null ? Permissao::ProgramacaoBloqueiosTodas : Permissao::ProgramacaoGerir;
        $permitido = $igrejaId === null ? $this->alcance->temNaOrganizacao($permissao) : $this->alcance->pode($permissao, $igrejaId);
        if (! $permitido) {
            Log::info('authz.denied', ['permissao' => $permissao->value]);

            return Resultado::negado();
        }
        if (! $periodo->cabeNoLimite()) {
            return Resultado::invalido(['fim' => 'periodo_longo']);
        }

        $ator = $this->alcance->ator();
        $this->bloqueios->travarAgenda($ator->organizacaoId);
        $cultos = $this->cultos->noPeriodo($igrejaId, $periodo->inicio, $periodo->fim);
        if ($cultos !== [] && ! $confirmado) {
            return Resultado::falha(409, 'cultos_no_periodo', $cultos);
        }

        $bloqueio = $this->bloqueios->criar($ator->organizacaoId, $igrejaId, $periodo->inicio, $periodo->fim, $motivo);
        foreach ($cultos as $culto) {
            $this->cancelamento->cancelar($culto, $bloqueio->uuid);
        }
        $this->auditoria->registrar(
            evento: EventoAuditoria::DiaBloqueado,
            organizacaoId: $ator->organizacaoId,
            alvoTipo: 'dia_bloqueado',
            alvoId: $bloqueio->uuid,
            acessoId: $ator->acessoId,
            contaId: $ator->contaId,
            igrejaId: $igrejaId,
            metadados: [
                'inicio' => $periodo->inicio,
                'fim' => $periodo->fim,
                'todas_as_igrejas' => $igrejaId === null,
                'cultos_cancelados' => count($cultos),
            ],
        );

        return Resultado::ok(['bloqueio' => $bloqueio, 'cancelados' => $cultos], 201);
    }
}
