<?php

namespace App\Modules\Programacao\Application\ProgramacaoFixa;

use App\Modules\Autorizacao\Contracts\AlcanceAtual;
use App\Modules\Autorizacao\Domain\Permissao;
use App\Modules\Programacao\Application\Resultado;
use Illuminate\Support\Facades\Log;

/** Altera a programação, sem trocar de igreja. Vale para as próximas gerações: culto já criado não muda. */
final readonly class AlterarProgramacao
{
    public function __construct(
        private AlcanceAtual $alcance,
        private ProgramacoesFixas $programacoes,
    ) {}

    public function executar(string $uuid, DadosDaProgramacao $dados): Resultado
    {
        $igrejas = $this->alcance->igrejasCom(Permissao::ProgramacaoGerir);
        if ($igrejas === []) {
            Log::info('authz.denied', ['permissao' => Permissao::ProgramacaoGerir->value]);

            return Resultado::negado();
        }

        $antes = $this->programacoes->bloquear($uuid);
        if ($antes === null || ! in_array($antes->igrejaId, $igrejas, true)) {
            return Resultado::falha(404, 'programacao_inexistente');
        }

        $programacao = $this->programacoes->alterar($antes, $dados);
        Log::info('programacao.fixa_alterada', [
            'entity' => 'programacao_fixa', 'entity_id' => $uuid, 'igreja_id' => $antes->igrejaId, 'ativa' => $dados->ativa,
        ]);

        return Resultado::ok($programacao);
    }
}
