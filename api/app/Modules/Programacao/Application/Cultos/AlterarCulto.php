<?php

namespace App\Modules\Programacao\Application\Cultos;

use App\Modules\Autorizacao\Contracts\AlcanceAtual;
use App\Modules\Autorizacao\Domain\Permissao;
use App\Modules\Programacao\Application\DiasBloqueados\DiasBloqueados;
use App\Modules\Programacao\Application\Resultado;
use App\Modules\Programacao\Contracts\Eventos\CultoAlterado;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** Altera o culto, sem trocar de igreja. Mudar data ou horário publica `CultoAlterado` depois do commit. */
final readonly class AlterarCulto
{
    public function __construct(
        private AlcanceAtual $alcance,
        private CadastroDeCultos $cultos,
        private DiasBloqueados $bloqueios,
    ) {}

    public function executar(string $cultoUuid, DadosDoCulto $dados): Resultado
    {
        $igrejas = $this->alcance->igrejasCom(Permissao::ProgramacaoGerir);
        if ($igrejas === []) {
            Log::info('authz.denied', ['permissao' => Permissao::ProgramacaoGerir->value]);

            return Resultado::negado();
        }

        $organizacaoId = $this->alcance->ator()->organizacaoId;
        $this->bloqueios->travarAgenda($organizacaoId);
        $antes = $this->cultos->bloquear($cultoUuid);
        if ($antes === null || ! in_array($antes->igrejaId, $igrejas, true)) {
            return Resultado::falha(404, 'culto_inexistente');
        }
        if ($antes->data !== $dados->data && $this->bloqueios->bloqueado($antes->igrejaId, $dados->data)) {
            return Resultado::invalido(['data' => 'dia_bloqueado']);
        }

        $culto = $this->cultos->alterar($antes, $dados);
        $mudouDeHorario = $culto->mudouDeHorario($antes);
        if ($mudouDeHorario) {
            DB::afterCommit(static fn () => event(new CultoAlterado($organizacaoId, $antes, $culto)));
        }
        Log::info('programacao.culto_alterado', [
            'entity' => 'culto', 'entity_id' => $culto->uuid, 'igreja_id' => $culto->igrejaId, 'data' => $culto->data, 'mudou_horario' => $mudouDeHorario,
        ]);

        return Resultado::ok($culto);
    }
}
