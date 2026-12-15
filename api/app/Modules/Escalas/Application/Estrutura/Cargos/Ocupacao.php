<?php

namespace App\Modules\Escalas\Application\Estrutura\Cargos;

use App\Modules\Auditoria\Domain\EventoAuditoria;
use App\Modules\Autorizacao\Contracts\AlcanceAtual;
use App\Modules\Avisos\Contracts\Avisos;
use App\Modules\Avisos\Contracts\Destinatario;
use App\Modules\Avisos\Contracts\Referencia;
use App\Modules\Avisos\Domain\TipoAviso;
use App\Modules\Escalas\Application\Estrutura\Ministerios\Ministerio;
use App\Modules\Escalas\Application\Estrutura\RegistroDoMinisterio;
use App\Modules\Identidade\Contracts\AcessosDaOrganizacao;
use App\Modules\Pessoas\Contracts\ContatosDaPessoa;

/**
 * Troca o ocupante do cargo na hora (RN-04; OIK-ADR-0017 §5): encerra a ocupação anterior, abre a nova,
 * torna o novo ocupante membro, avisa os dois e audita o de/para. O anterior continua membro.
 */
final readonly class Ocupacao
{
    public function __construct(
        private AlcanceAtual $alcance,
        private Cargos $cargos,
        private AcessosDaOrganizacao $acessos,
        private ContatosDaPessoa $pessoas,
        private Avisos $avisos,
        private RegistroDoMinisterio $registro,
    ) {}

    /** @param  int|null  $pessoaId  null deixa o cargo vago; quem chama já conferiu o acesso ativo */
    public function definir(Cargo $cargo, Ministerio $ministerio, ?int $pessoaId): void
    {
        if ($cargo->ocupanteId === $pessoaId) {
            return;
        }

        $encerrada = $this->cargos->desocupar($cargo->id);
        if ($encerrada !== null && $cargo->ocupanteId !== null) {
            $this->avisar(TipoAviso::CargoRetirado, $cargo->ocupanteId, $encerrada, null);
        }
        if ($pessoaId !== null) {
            $organizacaoId = $this->alcance->ator()->organizacaoId;
            $aberta = $this->cargos->ocupar($organizacaoId, $cargo->id, $pessoaId);
            $this->cargos->tornarMembro($organizacaoId, $ministerio->id, $pessoaId);
            // Cargo sem liderança não dá painel: o aviso abre a área do membro.
            $this->avisar(TipoAviso::CargoAtribuido, $pessoaId, $aberta, $cargo->lideranca ? null : '/membro');
        }

        $this->auditar($cargo, $ministerio, $cargo->lideranca, $pessoaId);
    }

    /** O cargo ocupado ganhou ou perdeu a liderança: o ocupante é o mesmo, mas o que ele pode mudou. */
    public function liderancaMudou(Cargo $cargo, Ministerio $ministerio, bool $lideranca): void
    {
        if ($cargo->ocupanteId !== null) {
            $this->auditar($cargo, $ministerio, $lideranca, $cargo->ocupanteId);
        }
    }

    private function auditar(Cargo $cargo, Ministerio $ministerio, bool $lideranca, ?int $pessoaId): void
    {
        $this->registro->registrar(
            $pessoaId === null ? EventoAuditoria::CargoDesocupado : EventoAuditoria::CargoOcupado,
            $ministerio,
            [
                'ministerio_id' => $ministerio->uuid,
                'cargo_id' => $cargo->uuid,
                'lideranca' => $lideranca,
                'pessoa_anterior_id' => $cargo->ocupanteId === null ? null : $this->pessoas->uuid($cargo->ocupanteId),
                'pessoa_nova_id' => $pessoaId === null ? null : $this->pessoas->uuid($pessoaId),
            ],
        );
    }

    /** Quem já não tem acesso ativo não recebe: não há área do membro para abrir. */
    private function avisar(TipoAviso $tipo, int $pessoaId, string $ocupacaoUuid, ?string $destino): void
    {
        $acessoId = $this->acessos->ativoDaPessoa($pessoaId);
        $contaId = $acessoId === null ? null : ($this->acessos->contasAtivas([$acessoId])[$acessoId] ?? null);
        if ($contaId !== null) {
            $this->avisos->registrar($tipo, [Destinatario::conta($contaId, $pessoaId, $destino)], new Referencia('ocupacao_cargo', $ocupacaoUuid));
        }
    }
}
