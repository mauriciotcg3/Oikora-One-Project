<?php

namespace App\Modules\Programacao\Application\Cultos;

use App\Modules\Autorizacao\Contracts\AlcanceAtual;
use App\Modules\Autorizacao\Domain\Permissao;
use App\Modules\Programacao\Application\DiasBloqueados\DiasBloqueados;
use App\Modules\Programacao\Application\Resultado;
use Illuminate\Support\Facades\Log;

/** Cria o culto; dia sem culto recusa (RN-16). Só o cancelamento é auditado; criar e alterar vão para o log. */
final readonly class CriarCulto
{
    public function __construct(
        private AlcanceAtual $alcance,
        private CadastroDeCultos $cultos,
        private DiasBloqueados $bloqueios,
    ) {}

    public function executar(int $igrejaId, DadosDoCulto $dados): Resultado
    {
        if (! $this->alcance->pode(Permissao::ProgramacaoGerir, $igrejaId)) {
            Log::info('authz.denied', ['permissao' => Permissao::ProgramacaoGerir->value]);

            return Resultado::negado();
        }

        $organizacaoId = $this->alcance->ator()->organizacaoId;
        $this->bloqueios->travarAgenda($organizacaoId);
        if ($this->bloqueios->bloqueado($igrejaId, $dados->data)) {
            return Resultado::invalido(['data' => 'dia_bloqueado']);
        }

        $culto = $this->cultos->criar($organizacaoId, $igrejaId, $dados);
        Log::info('programacao.culto_criado', ['entity' => 'culto', 'entity_id' => $culto->uuid, 'igreja_id' => $igrejaId, 'data' => $culto->data]);

        return Resultado::ok($culto, 201);
    }
}
