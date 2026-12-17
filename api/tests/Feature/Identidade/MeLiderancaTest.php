<?php

/** Liderança no `/me` (OIK-SPEC-0006 T-09; OIK-ADR-0019 §3). */
beforeEach(function (): void {
    $this->org = criarOrganizacao('Igreja Central');
    $this->sede = criarIgreja($this->org, 'Sede');
    $this->midia = criarMinisterio($this->org, $this->sede, 'Mídia');
    $this->projecao = criarMinisterio($this->org, $this->sede, 'Projeção', ['ministerio_pai_id' => $this->midia]);
    $this->banda = criarMinisterio($this->org, $this->sede, 'Banda');
    $this->paulo = criarMembroComConta($this->org, $this->sede, 'Paulo');
    $this->uuids = fn (int ...$ids): array => array_map(fn (int $id): string => uuidDe('ministerios', $id), $ids);
});

it('traz os ministérios liderados, com os sub-ministérios, e os que monta', function (): void {
    criarCargo($this->org, $this->midia, pessoaId: $this->paulo['pessoa']);
    criarMembroDoMinisterio($this->org, $this->banda, $this->paulo['pessoa']);
    criarDelegacao($this->org, $this->banda, $this->paulo['pessoa']);
    entrarComoMembro($this->paulo);

    $lideranca = $this->getJson('/api/v1/me')->assertOk()->json('data.lideranca');

    expect($lideranca['ministerios_liderados'])->toEqualCanonicalizing(($this->uuids)($this->midia, $this->projecao))
        ->and($lideranca['ministerios_que_monta'])->toEqualCanonicalizing(($this->uuids)($this->midia, $this->projecao, $this->banda));
});

it('traz listas vazias para membro sem liderança e para conta sem organização', function (bool $comAcesso): void {
    criarMembroDoMinisterio($this->org, $this->midia, $this->paulo['pessoa']);
    $comAcesso ? entrarComoMembro($this->paulo) : logado();

    $this->getJson('/api/v1/me')->assertOk()
        ->assertJsonPath('data.lideranca', ['ministerios_liderados' => [], 'ministerios_que_monta' => []]);
})->with(['membro' => true, 'sem organização' => false]);

it('considera só a organização ativa', function (): void {
    criarCargo($this->org, $this->midia, pessoaId: $this->paulo['pessoa']);
    $outra = criarOrganizacao('Outra');
    $igreja = criarIgreja($outra);
    $pessoa = criarPessoa($outra, $igreja);
    criarAcesso($outra, $this->paulo['conta'], $pessoa);
    $louvor = criarMinisterio($outra, $igreja, 'Louvor');
    criarCargo($outra, $louvor, pessoaId: $pessoa);
    entrarComoMembro($this->paulo);

    $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.lideranca.ministerios_liderados', []);
    $this->putJson('/api/v1/me/organizacao-ativa', ['organizacao' => uuidDe('organizacoes', $outra)])->assertNoContent();
    $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.lideranca.ministerios_liderados', ($this->uuids)($louvor));
});
