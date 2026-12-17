<?php

namespace App\Modules\Escalas\Application\Estrutura\Ministerios;

use App\Modules\Auditoria\Application\AuditaCom;
use App\Modules\Auditoria\Domain\EventoAuditoria;
use App\Modules\Autorizacao\Application\RequerPermissao;
use App\Modules\Autorizacao\Contracts\AlcanceAtual;
use App\Modules\Autorizacao\Domain\Permissao;
use App\Modules\Escalas\Application\Estrutura\GestaoDaEstrutura;
use App\Modules\Escalas\Application\Estrutura\RegistroDoMinisterio;
use App\Modules\Escalas\Application\Resultado;
use App\Modules\Escalas\Domain\Estrutura\MinisterioDesativado;
use Illuminate\Support\Facades\DB;

/**
 * Altera o ministério, sem trocar de igreja. Desativar é recusado com sub-ministérios ativos (RN-24), vai para
 * a auditoria como `ministerio.desativado` e publica `MinisterioDesativado` depois do commit (RN-26).
 */
#[RequerPermissao(Permissao::MinisteriosGerir)]
#[AuditaCom(EventoAuditoria::MinisterioAlterado)]
final readonly class AlterarMinisterio
{
    public function __construct(
        private AlcanceAtual $alcance,
        private GestaoDaEstrutura $gestao,
        private Ministerios $ministerios,
        private ConferenciaDoMinisterio $conferencia,
        private RegistroDoMinisterio $registro,
    ) {}

    public function executar(string $uuid, DadosDoMinisterio $dados): Resultado
    {
        $organizacaoId = $this->alcance->ator()->organizacaoId;
        $this->ministerios->travarEstrutura($organizacaoId);
        $atual = $this->gestao->ministerio($uuid);
        if ($atual instanceof Resultado) {
            return $atual;
        }

        $ativo = $dados->ativo ?? $atual->ativo;
        $pai = $dados->paiUuid === null ? null : $this->ministerios->porUuid($dados->paiUuid);
        $erros = $this->conferencia->erros($atual->igrejaId, $dados, $pai, $atual, $ativo);
        if ($erros !== []) {
            return Resultado::invalido($erros);
        }

        $desativou = $atual->ativo && ! $ativo;
        $ativos = $desativou ? $this->subministeriosAtivos($atual->id) : [];
        if ($ativos !== []) {
            return Resultado::falha(422, 'tem_subministerios_ativos', $ativos);
        }

        $ministerio = $this->ministerios->alterar($atual, $pai?->id, $ativo, $dados);
        if ($ministerio == $atual) {
            return Resultado::ok($ministerio);
        }
        $this->registro->registrar(
            $desativou ? EventoAuditoria::MinisterioDesativado : EventoAuditoria::MinisterioAlterado,
            $ministerio,
            ['ministerio_pai_id' => $pai?->uuid],
        );
        if ($desativou) {
            DB::afterCommit(static fn () => event(new MinisterioDesativado($organizacaoId, $ministerio->id)));
        }

        return Resultado::ok($ministerio);
    }

    /** @return list<Ministerio> */
    private function subministeriosAtivos(int $id): array
    {
        return array_values(array_filter($this->ministerios->subministerios($id), static fn (Ministerio $filho): bool => $filho->ativo));
    }
}
