<?php

use App\Modules\Autorizacao\Domain\Permissao;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

it('conta somente solicitações pendentes decidíveis pelo administrador atual', function (): void {
    $org = criarOrganizacao('Resumo Autorizações');
    $igreja = criarIgreja($org);
    usarOrganizacao($org);
    $admin = entrarNoPainel($org, $igreja, todasAsPermissoes(), sistema: 'administrador');
    $solicitante = entrarNoPainel($org, $igreja, [Permissao::PessoasVer]);

    $solicitacao = DB::connection('pgsql_dono')->table('solicitacoes_permissao')->insertGetId([
        'uuid' => (string) Str::uuid(),
        'organizacao_id' => $org,
        'solicitante_acesso_id' => $solicitante['acesso'],
        'estado' => 'pendente',
        'justificativa' => 'Necessidade operacional',
        'duracao_horas' => 2,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::connection('pgsql_dono')->table('solicitacao_permissoes')->insert([
        'organizacao_id' => $org,
        'solicitacao_id' => $solicitacao,
        'permissao' => Permissao::PessoasCriar->value,
        'escopo_tipo' => 'organizacao',
        'escopo_id' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    comSessao($admin['cookie']);
    $this->getJson('/api/v1/painel/autorizacao/solicitacoes/resumo-operacional')->assertOk()
        ->assertJsonPath('data.indicadores.0.chave', 'solicitacoes_pendentes')
        ->assertJsonPath('data.indicadores.0.valor', 1)
        ->assertJsonPath('data.indicadores.0.destino', '/solicitacoes?visao=aprovaveis');
});

it('omite o indicador quando o ator não tem poder de decisão', function (): void {
    $org = criarOrganizacao('Resumo Autorizações sem acesso');
    $igreja = criarIgreja($org);
    usarOrganizacao($org);
    entrarNoPainel($org, $igreja, [Permissao::PessoasVer]);

    $this->getJson('/api/v1/painel/autorizacao/solicitacoes/resumo-operacional')->assertOk()
        ->assertJsonPath('data.indicadores', [])
        ->assertJsonPath('data.avisos_de_disponibilidade.0.codigo', 'solicitacoes_nao_autorizado');
});
