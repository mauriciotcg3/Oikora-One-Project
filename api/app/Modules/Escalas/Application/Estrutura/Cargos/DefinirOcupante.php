<?php

namespace App\Modules\Escalas\Application\Estrutura\Cargos;

use App\Modules\Auditoria\Application\AuditaCom;
use App\Modules\Auditoria\Domain\EventoAuditoria;
use App\Modules\Autorizacao\Application\RequerPermissao;
use App\Modules\Autorizacao\Contracts\AlcanceAtual;
use App\Modules\Autorizacao\Domain\Permissao;
use App\Modules\Escalas\Application\Estrutura\GestaoDaEstrutura;
use App\Modules\Escalas\Application\Estrutura\Ministerios\Ministerios;
use App\Modules\Escalas\Application\Resultado;
use App\Modules\Identidade\Contracts\AcessoDeMembro;
use App\Modules\Pessoas\Contracts\ContatosDaPessoa;

/** Põe uma Pessoa no cargo ou o deixa vago. Só Pessoa com acesso ativo na organização ocupa (RN-04). */
#[RequerPermissao(Permissao::MinisteriosGerir)]
#[AuditaCom(EventoAuditoria::CargoOcupado)]
final readonly class DefinirOcupante
{
    public function __construct(
        private AlcanceAtual $alcance,
        private GestaoDaEstrutura $gestao,
        private Ministerios $ministerios,
        private ContatosDaPessoa $pessoas,
        private AcessoDeMembro $membros,
        private Ocupacao $ocupacao,
    ) {}

    /** @param  string|null  $pessoaUuid  null deixa o cargo vago */
    public function executar(string $cargoUuid, ?string $pessoaUuid): Resultado
    {
        $this->ministerios->travarEstrutura($this->alcance->ator()->organizacaoId);
        $encontrado = $this->gestao->cargo($cargoUuid);
        if ($encontrado instanceof Resultado) {
            return $encontrado;
        }

        $pessoaId = null;
        if ($pessoaUuid !== null) {
            $pessoaId = $this->pessoas->paraConvite($pessoaUuid)['id'] ?? null;
            if ($pessoaId === null) {
                return Resultado::invalido(['pessoa' => 'pessoa_inexistente']);
            }
            if (! $this->membros->pessoaTemAcessoAtivo($pessoaId)) {
                return Resultado::invalido(['pessoa' => 'pessoa_sem_acesso']);
            }
        }

        [$cargo, $ministerio] = $encontrado;
        $this->ocupacao->definir($cargo, $ministerio, $pessoaId);

        return Resultado::ok(new Cargo($cargo->id, $cargo->uuid, $cargo->ministerioId, $cargo->nome, $cargo->lideranca, $pessoaId));
    }
}
