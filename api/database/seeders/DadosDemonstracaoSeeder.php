<?php

namespace Database\Seeders;

use App\Modules\Avisos\Domain\TipoAviso;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Dados fictícios e idempotentes que tornam o painel inicial útil no ambiente local. */
final class DadosDemonstracaoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $db = DB::connection('pgsql_dono');

        $db->transaction(function () use ($db): void {
            $organizacaoId = (int) $db->table('organizacoes')
                ->where('identificador', 'demonstracao')
                ->value('id');

            if ($organizacaoId === 0) {
                return;
            }

            $igrejaSedeId = (int) $db->table('igrejas')
                ->where('organizacao_id', $organizacaoId)
                ->orderBy('id')
                ->value('id');

            $db->table('igrejas')->updateOrInsert(
                ['uuid' => '00000000-0000-4000-8000-000000000201'],
                [
                    'organizacao_id' => $organizacaoId,
                    'regional_id' => null,
                    'nome' => 'Comunidade Norte',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            );
            $igrejaDestinoId = (int) $db->table('igrejas')
                ->where('uuid', '00000000-0000-4000-8000-000000000201')
                ->value('id');

            $db->table('campos_obrigatorios')->updateOrInsert(
                [
                    'organizacao_id' => $organizacaoId,
                    'vinculo' => 'membro',
                    'campo' => 'nascimento',
                ],
                ['created_at' => now(), 'updated_at' => now()],
            );

            $pessoas = [
                [
                    'uuid' => '00000000-0000-4000-8000-000000000101',
                    'igreja_id' => $igrejaSedeId,
                    'nome' => 'Ana Martins',
                    'nome_busca' => 'ana martins',
                    'nascimento' => '1988-04-12',
                    'vinculo' => 'membro',
                    'matricula' => 'DEMO-001',
                ],
                [
                    'uuid' => '00000000-0000-4000-8000-000000000102',
                    'igreja_id' => $igrejaSedeId,
                    'nome' => 'João Almeida',
                    'nome_busca' => 'joao almeida',
                    'nascimento' => '1992-08-19',
                    'vinculo' => 'frequentador',
                    'matricula' => null,
                ],
                [
                    'uuid' => '00000000-0000-4000-8000-000000000103',
                    'igreja_id' => $igrejaDestinoId,
                    'nome' => 'João Almeida',
                    'nome_busca' => 'joao almeida',
                    'nascimento' => '1992-08-19',
                    'vinculo' => 'frequentador',
                    'matricula' => null,
                ],
                [
                    'uuid' => '00000000-0000-4000-8000-000000000104',
                    'igreja_id' => $igrejaSedeId,
                    'nome' => 'Mariana Costa',
                    'nome_busca' => 'mariana costa',
                    'nascimento' => null,
                    'vinculo' => 'membro',
                    'matricula' => 'DEMO-002',
                ],
                [
                    'uuid' => '00000000-0000-4000-8000-000000000105',
                    'igreja_id' => $igrejaSedeId,
                    'nome' => 'Rafael Santos',
                    'nome_busca' => 'rafael santos',
                    'nascimento' => '1996-01-27',
                    'vinculo' => 'visitante',
                    'matricula' => null,
                ],
            ];

            foreach ($pessoas as $pessoa) {
                $db->table('pessoas')->updateOrInsert(
                    ['uuid' => $pessoa['uuid']],
                    [
                        'organizacao_id' => $organizacaoId,
                        'igreja_id' => $pessoa['igreja_id'],
                        'nome' => $pessoa['nome'],
                        'nome_busca' => $pessoa['nome_busca'],
                        'nascimento' => $pessoa['nascimento'],
                        'vinculo' => $pessoa['vinculo'],
                        'situacao' => 'ativa',
                        'matricula' => $pessoa['matricula'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                );
            }

            $contaId = (int) $db->table('contas')->where('email', 'demo@oikora.test')->value('id');
            $acessoId = (int) $db->table('acessos')
                ->where('organizacao_id', $organizacaoId)
                ->where('conta_id', $contaId)
                ->where('estado', 'ativo')
                ->value('id');
            $pessoaTransferidaId = (int) $db->table('pessoas')
                ->where('uuid', '00000000-0000-4000-8000-000000000105')
                ->value('id');

            $db->table('transferencias')->updateOrInsert(
                ['uuid' => '00000000-0000-4000-8000-000000000301'],
                [
                    'organizacao_id' => $organizacaoId,
                    'pessoa_id' => $pessoaTransferidaId,
                    'igreja_origem_id' => $igrejaSedeId,
                    'igreja_destino_id' => $igrejaDestinoId,
                    'estado' => 'solicitada',
                    'solicitada_por_acesso_id' => $acessoId,
                    'decidida_por_acesso_id' => null,
                    'decidida_em' => null,
                    'justificativa' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            );

            $avisos = [
                ['uuid' => '00000000-0000-4000-8000-000000000401', 'tipo' => TipoAviso::TransferenciaSolicitada->value, 'referencia_id' => 'transferencia-pendente', 'destino' => '/pessoas/operacoes'],
                ['uuid' => '00000000-0000-4000-8000-000000000402', 'tipo' => TipoAviso::LimiteWhatsappAlerta->value, 'referencia_id' => 'limite-whatsapp', 'destino' => '/whatsapp'],
                ['uuid' => '00000000-0000-4000-8000-000000000403', 'tipo' => TipoAviso::TransferenciaDecidida->value, 'referencia_id' => 'aviso-informativo', 'destino' => null],
            ];

            foreach ($avisos as $aviso) {
                $db->table('avisos')->updateOrInsert(
                    ['uuid' => $aviso['uuid']],
                    [
                        'organizacao_id' => $organizacaoId,
                        'tipo' => $aviso['tipo'],
                        'conta_id' => $contaId,
                        'pessoa_id' => null,
                        'destinatario' => 'conta:'.$contaId,
                        'referencia_tipo' => 'demonstracao_dashboard',
                        'referencia_id' => $aviso['referencia_id'],
                        'chave' => '',
                        'destino' => $aviso['destino'],
                        'lido_em' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                );
            }
        });
    }
}
