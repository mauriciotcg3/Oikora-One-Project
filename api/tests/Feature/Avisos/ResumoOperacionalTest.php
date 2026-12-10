<?php

use App\Modules\Autorizacao\Domain\Permissao;
use App\Modules\Avisos\Domain\TipoAviso;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

it('conta somente avisos não lidos do destinatário e não expõe conteúdo pessoal', function (): void {
    $org = criarOrganizacao('Resumo Avisos');
    $igreja = criarIgreja($org);
    usarOrganizacao($org);
    $ator = entrarNoPainel($org, $igreja, [Permissao::PessoasVer]);
    $outraConta = criarContaVerificada(['email' => 'outro-resumo@exemplo.test', 'celular' => '+5511900012345']);

    foreach ([[$ator['conta'], null], [$ator['conta'], now()], [$outraConta, null]] as [$conta, $lidoEm]) {
        $uuid = (string) Str::uuid();
        DB::connection('pgsql_dono')->table('avisos')->insert([
            'uuid' => $uuid,
            'organizacao_id' => $org,
            'tipo' => TipoAviso::TransferenciaSolicitada->value,
            'conta_id' => $conta,
            'destinatario' => 'conta:'.$conta,
            'referencia_tipo' => 'teste_resumo',
            'referencia_id' => $uuid,
            'destino' => '/pessoas/operacoes?aba=transferencias',
            'lido_em' => $lidoEm,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    $resposta = $this->getJson('/api/v1/avisos/resumo-operacional')->assertOk();
    $resposta->assertJsonPath('data.indicadores.0.chave', 'avisos_nao_lidos')
        ->assertJsonPath('data.indicadores.0.valor', 1)
        ->assertJsonMissingPath('data.indicadores.0.texto')
        ->assertJsonMissingPath('data.indicadores.0.destinatario');
});
