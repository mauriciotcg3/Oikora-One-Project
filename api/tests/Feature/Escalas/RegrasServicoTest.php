<?php

/** Regras de serviço da Pessoa (OIK-SPEC-0006 T-10; P2 FR-012; RN-09). */
beforeEach(function (): void {
    $this->org = criarOrganizacao('Igreja Central');
    $this->sede = criarIgreja($this->org, 'Sede');
    $this->midia = criarMinisterio($this->org, $this->sede, 'Mídia');
    $this->paulo = criarMembroComConta($this->org, $this->sede, 'Paulo');
    criarCargo($this->org, $this->midia, pessoaId: $this->paulo['pessoa']);
    $this->rita = criarPessoa($this->org, $this->sede, ['nome' => 'Rita']);
    $this->membro = uuidDe('membros_ministerio', criarMembroDoMinisterio($this->org, $this->midia, $this->rita));
    $this->rota = rotaDaLideranca($this->midia, "/membros/{$this->membro}/regras");
    entrarComoMembro($this->paulo);
});

it('sem regra gravada, a Pessoa serve em qualquer dia', function (): void {
    $this->getJson($this->rota)->assertOk()->assertJsonPath('data', [
        'dias_semana' => [], 'periodos' => [], 'max_mes' => null, 'um_por_dia' => false, 'par' => null,
    ]);
});

it('grava a regra inteira e troca tudo a cada vez', function (): void {
    $par = criarPessoa($this->org, $this->sede, ['nome' => 'Davi']);
    $regra = ['dias_semana' => [3, 0], 'periodos' => ['noite', 'manha'], 'max_mes' => 4, 'um_por_dia' => true, 'par' => uuidDe('pessoas', $par)];

    $this->putJson($this->rota, $regra)->assertOk()->assertJsonPath('data', [
        'dias_semana' => [0, 3], 'periodos' => ['manha', 'noite'], 'max_mes' => 4, 'um_por_dia' => true,
        'par' => ['uuid' => uuidDe('pessoas', $par), 'nome' => 'Davi'],
    ]);
    $this->getJson($this->rota)->assertJsonPath('data.dias_semana', [0, 3])->assertJsonPath('data.periodos', ['manha', 'noite'])->assertJsonPath('data.par.nome', 'Davi');

    $this->putJson($this->rota, ['max_mes' => 2])->assertOk()->assertJsonPath('data', [
        'dias_semana' => [], 'periodos' => [], 'max_mes' => 2, 'um_por_dia' => false, 'par' => null,
    ]);
});

it('a regra é da Pessoa e vale nos ministérios de todas as igrejas', function (): void {
    $this->putJson($this->rota, ['dias_semana' => [0], 'max_mes' => 2])->assertOk();

    $norte = criarIgreja($this->org, 'Norte');
    $recepcao = criarMinisterio($this->org, $norte, 'Recepção');
    $ana = criarMembroComConta($this->org, $norte, 'Ana');
    criarCargo($this->org, $recepcao, pessoaId: $ana['pessoa']);
    $membro = uuidDe('membros_ministerio', criarMembroDoMinisterio($this->org, $recepcao, $this->rita));
    entrarComoMembro($ana);

    $this->getJson(rotaDaLideranca($recepcao, "/membros/{$membro}/regras"))->assertOk()
        ->assertJsonPath('data.dias_semana', [0])->assertJsonPath('data.max_mes', 2);
    // Pela rota do próprio ministério não se chega ao membro de outro.
    $this->getJson(rotaDaLideranca($recepcao, "/membros/{$this->membro}/regras"))->assertNotFound()->assertJsonPath('codigo', 'membro_inexistente');
});

it('valida a regra', function (array $dados, string $campo): void {
    $this->putJson($this->rota, $dados)->assertUnprocessable()->assertJsonValidationErrors([$campo]);
})->with([
    [['dias_semana' => [7]], 'dias_semana.0'],
    [['periodos' => ['madrugada']], 'periodos.0'],
    [['max_mes' => 0], 'max_mes'],
    [['par' => 'x'], 'par'],
]);

it('o par é outra Pessoa da organização', function (): void {
    $outra = criarOrganizacao('Outra');
    $deFora = criarPessoa($outra, criarIgreja($outra));

    $this->putJson($this->rota, ['par' => uuidDe('pessoas', $deFora)])->assertUnprocessable()->assertJsonValidationErrors(['par' => 'pessoa_inexistente']);
    $this->putJson($this->rota, ['par' => uuidDe('pessoas', $this->rita)])->assertUnprocessable()->assertJsonValidationErrors(['par' => 'par_e_a_mesma_pessoa']);
});
