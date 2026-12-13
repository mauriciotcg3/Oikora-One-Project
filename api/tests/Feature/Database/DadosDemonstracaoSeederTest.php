<?php

use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;

it('popula o dashboard de demonstracao com dados acionaveis sem duplicar', function (): void {
    $ambienteAnterior = app()->environment();
    app()->detectEnvironment(static fn (): string => 'local');

    try {
        app(DatabaseSeeder::class)->run();
        app(DatabaseSeeder::class)->run();
    } finally {
        app()->detectEnvironment(static fn (): string => $ambienteAnterior);
    }

    $db = DB::connection('pgsql_dono');
    $organizacaoId = (int) $db->table('organizacoes')->where('identificador', 'demonstracao')->value('id');
    $contaId = (int) $db->table('contas')->where('email', 'demo@oikora.test')->value('id');

    expect($organizacaoId)->toBeGreaterThan(0)
        ->and($db->table('pessoas')->whereIn('uuid', [
            '00000000-0000-4000-8000-000000000101',
            '00000000-0000-4000-8000-000000000102',
            '00000000-0000-4000-8000-000000000103',
            '00000000-0000-4000-8000-000000000104',
            '00000000-0000-4000-8000-000000000105',
        ])->count())->toBe(5)
        ->and($db->table('pessoas')->where('nome_busca', 'joao almeida')->where('nascimento', '1992-08-19')->count())->toBe(2)
        ->and($db->table('campos_obrigatorios')->where([
            'organizacao_id' => $organizacaoId,
            'vinculo' => 'membro',
            'campo' => 'nascimento',
        ])->count())->toBe(1)
        ->and($db->table('transferencias')->where('uuid', '00000000-0000-4000-8000-000000000301')->where('estado', 'solicitada')->count())->toBe(1)
        ->and($db->table('avisos')->where('conta_id', $contaId)->where('referencia_tipo', 'demonstracao_dashboard')->whereNull('lido_em')->count())->toBe(3)
        ->and($db->table('avisos')->where('conta_id', $contaId)->where('referencia_tipo', 'demonstracao_dashboard')->whereNotNull('destino')->count())->toBe(2)
        ->and($db->table('avisos')->where('conta_id', $contaId)->where('referencia_tipo', 'demonstracao_dashboard')->whereNotNull('destino')->orderBy('destino')->pluck('destino')->all())
        ->toBe(['/pessoas/operacoes', '/whatsapp']);
});
