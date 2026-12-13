<?php

namespace Database\Seeders;

use App\Shared\Cifra\CampoSensivelEncrypter;
use Illuminate\Database\Connection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Dados fictícios das jornadas críticas no Playwright (T-45; só no dev, OIK-ADR-0011 §4). Roda depois
 * do DemonstracaoSeeder e repetir não duplica:
 * - `admin.e2e@oikora.test`: Administrador (papel de sistema, exige 2FA) com 2FA por e-mail e acesso
 *   a duas organizações, para o login com código e a troca de organização;
 * - organização `Comunidade E2E`, a segunda desse acesso;
 * - tipo sanguíneo na ficha de uma pessoa da Igreja Norte, que a secretaria da Norte abre sem ver.
 */
class E2eSeeder extends Seeder
{
    public const ADMINISTRADOR = 'admin.e2e@oikora.test';

    private const SENHA = 'oikora123';

    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        Artisan::call('oikora:organizacao:provisionar', [
            'identificador' => 'e2e-segunda',
            '--nome' => 'Comunidade E2E',
            '--igreja' => 'Sede da Comunidade',
            '--admin-nome' => 'Administração Comunidade',
            '--admin-email' => 'convite.e2e@oikora.test',
            '--operador' => 'seeder',
            '--motivo' => 'dados_ficticios',
        ]);

        $db = DB::connection('pgsql_dono');

        $db->transaction(function () use ($db): void {
            $contaId = $this->contaDoAdministrador($db);

            foreach (['demonstracao', 'e2e-segunda'] as $identificador) {
                $organizacaoId = (int) $db->table('organizacoes')->where('identificador', $identificador)->value('id');
                $this->administradorNa($db, $organizacaoId, $contaId);
            }

            $this->saudeNaFicha($db, 'demonstracao', 'Fernanda Ribeiro', 'O+');
        });
    }

    private function contaDoAdministrador(Connection $db): int
    {
        $db->table('contas')->insertOrIgnore([
            'uuid' => (string) Str::uuid(),
            'email' => self::ADMINISTRADOR,
            'email_verificado_em' => now(),
            'celular' => '+5511999990010',
            'celular_verificado_em' => now(),
            'password' => Hash::make(self::SENHA),
            'estado' => 'ativa',
            'dois_fatores_canal' => 'email',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return (int) $db->table('contas')->where('email', self::ADMINISTRADOR)->value('id');
    }

    private function administradorNa(Connection $db, int $organizacaoId, int $contaId): void
    {
        $papelId = (int) $db->table('papeis')
            ->where('organizacao_id', $organizacaoId)
            ->where('sistema', 'administrador')
            ->value('id');

        $acessoId = $db->table('acessos')
            ->where('organizacao_id', $organizacaoId)
            ->where('conta_id', $contaId)
            ->where('estado', 'ativo')
            ->value('id');

        if ($acessoId === null) {
            $igrejaId = (int) $db->table('igrejas')->where('organizacao_id', $organizacaoId)->orderBy('id')->value('id');
            $pessoaId = $this->inserir($db, 'pessoas', [
                'organizacao_id' => $organizacaoId,
                'igreja_id' => $igrejaId,
                'nome' => 'Administração Jornadas',
                'nome_busca' => 'administracao jornadas',
                'vinculo' => 'membro',
            ]);
            $acessoId = $this->inserir($db, 'acessos', [
                'organizacao_id' => $organizacaoId,
                'conta_id' => $contaId,
                'pessoa_id' => $pessoaId,
                'estado' => 'ativo',
                'origem' => 'convite',
            ]);
        }

        $atribuido = $db->table('atribuicoes_papel')
            ->where('organizacao_id', $organizacaoId)
            ->where('acesso_id', $acessoId)
            ->where('papel_id', $papelId)
            ->exists();

        if (! $atribuido) {
            $this->inserir($db, 'atribuicoes_papel', [
                'organizacao_id' => $organizacaoId,
                'acesso_id' => (int) $acessoId,
                'papel_id' => $papelId,
                'escopo_tipo' => 'organizacao',
                'escopo_id' => null,
            ]);
        }
    }

    /** Campo de saúde gravado cifrado, como a ficha grava (CampoSensivel, T-09). */
    private function saudeNaFicha(Connection $db, string $organizacao, string $nome, string $tipoSanguineo): void
    {
        $organizacaoId = (int) $db->table('organizacoes')->where('identificador', $organizacao)->value('id');

        $db->table('pessoas')
            ->where('organizacao_id', $organizacaoId)
            ->where('nome', $nome)
            ->whereNull('tipo_sanguineo')
            ->update([
                'tipo_sanguineo' => app(CampoSensivelEncrypter::class)->encryptString($tipoSanguineo),
                'updated_at' => now(),
            ]);
    }

    /** @param  array<string, mixed>  $dados */
    private function inserir(Connection $db, string $tabela, array $dados): int
    {
        return (int) $db->table($tabela)->insertGetId([
            'uuid' => (string) Str::uuid(),
            'created_at' => now(),
            'updated_at' => now(),
            ...$dados,
        ]);
    }
}
