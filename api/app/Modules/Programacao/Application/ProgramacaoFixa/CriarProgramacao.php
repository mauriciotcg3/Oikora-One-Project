<?php

namespace App\Modules\Programacao\Application\ProgramacaoFixa;

use App\Modules\Autorizacao\Contracts\AlcanceAtual;
use App\Modules\Autorizacao\Domain\Permissao;
use App\Modules\Programacao\Application\Resultado;
use Illuminate\Support\Facades\Log;

/** Cria a programação fixa. Os cultos só nascem na geração; como nos cultos, criar e alterar vão para o log. */
final readonly class CriarProgramacao
{
    public function __construct(
        private AlcanceAtual $alcance,
        private ProgramacoesFixas $programacoes,
    ) {}

    public function executar(int $igrejaId, DadosDaProgramacao $dados): Resultado
    {
        if (! $this->alcance->pode(Permissao::ProgramacaoGerir, $igrejaId)) {
            Log::info('authz.denied', ['permissao' => Permissao::ProgramacaoGerir->value]);

            return Resultado::negado();
        }

        $programacao = $this->programacoes->criar($this->alcance->ator()->organizacaoId, $igrejaId, $dados);
        Log::info('programacao.fixa_criada', ['entity' => 'programacao_fixa', 'entity_id' => $programacao->uuid, 'igreja_id' => $igrejaId]);

        return Resultado::ok($programacao, 201);
    }
}
