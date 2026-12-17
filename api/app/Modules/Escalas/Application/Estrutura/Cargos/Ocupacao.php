<?php

namespace App\Modules\Escalas\Application\Estrutura\Cargos;

use App\Modules\Auditoria\Domain\EventoAuditoria;
use App\Modules\Autorizacao\Contracts\AlcanceAtual;
use App\Modules\Avisos\Contracts\Referencia;
use App\Modules\Avisos\Domain\TipoAviso;
use App\Modules\Escalas\Application\Estrutura\AvisoAoMembro;
use App\Modules\Escalas\Application\Estrutura\Ministerios\Ministerio;
use App\Modules\Escalas\Application\Estrutura\RegistroDoMinisterio;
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
        private ContatosDaPessoa $pessoas,
        private AvisoAoMembro $aviso,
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
            $this->aviso->enviar(TipoAviso::CargoRetirado, $cargo->ocupanteId, new Referencia('ocupacao_cargo', $encerrada));
        }
        if ($pessoaId !== null) {
            $organizacaoId = $this->alcance->ator()->organizacaoId;
            $aberta = $this->cargos->ocupar($organizacaoId, $cargo->id, $pessoaId);
            $this->cargos->tornarMembro($organizacaoId, $ministerio->id, $pessoaId);
            // Cargo sem liderança não dá painel: o aviso abre a área do membro.
            $this->aviso->enviar(TipoAviso::CargoAtribuido, $pessoaId, new Referencia('ocupacao_cargo', $aberta), $cargo->lideranca ? null : '/membro');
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
}
