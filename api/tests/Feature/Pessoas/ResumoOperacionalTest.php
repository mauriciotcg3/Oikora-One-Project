<?php

use App\Modules\Autorizacao\Domain\Permissao;

it('expõe somente indicadores de pessoas autorizados no alcance atual sem PII', function (): void {
    $org = criarOrganizacao('Resumo Pessoas');
    $igrejaA = criarIgreja($org, 'Igreja A');
    $igrejaB = criarIgreja($org, 'Igreja B');
    criarPessoa($org, $igrejaA, ['nome' => 'Ativa A', 'situacao' => 'ativa']);
    criarPessoa($org, $igrejaB, ['nome' => 'Ativa B', 'situacao' => 'ativa']);

    usarOrganizacao($org);
    entrarNoPainel($org, $igrejaA, [Permissao::PessoasVer], 'igreja', $igrejaA);

    $resposta = $this->getJson('/api/v1/painel/pessoas/resumo-operacional')->assertOk();

    $resposta->assertJsonPath('data.alcance.tipo', 'igreja')
        ->assertJsonPath('data.indicadores.0.chave', 'pessoas_ativas')
        ->assertJsonPath('data.indicadores.0.valor', 1)
        ->assertJsonMissingPath('data.indicadores.0.nome')
        ->assertJsonMissing(['chave' => 'transferencias_pendentes']);
});

it('omite todos os indicadores de pessoas quando o ator não pode consultar o módulo', function (): void {
    $org = criarOrganizacao('Resumo Pessoas sem acesso');
    $igreja = criarIgreja($org);
    usarOrganizacao($org);
    entrarNoPainel($org, $igreja, [Permissao::AuditoriaVer]);

    $this->getJson('/api/v1/painel/pessoas/resumo-operacional')->assertOk()
        ->assertJsonPath('data.indicadores', [])
        ->assertJsonPath('data.avisos_de_disponibilidade.0.codigo', 'pessoas_nao_autorizado');
});
