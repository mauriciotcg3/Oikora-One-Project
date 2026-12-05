<?php

namespace Database\Seeders;

use App\Modules\Autorizacao\Domain\Permissao;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Dados fictícios para demonstrar o painel (só no dev; repetir o seed não duplica).
 * Datas são relativas a hoje: aniversários e novos convertidos sempre aparecem nas telas.
 */
class DemonstracaoSeeder extends Seeder
{
    private const SENHA = 'oikora123';

    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $db = DB::connection('pgsql_dono');
        $organizacaoId = (int) $db->table('organizacoes')->where('identificador', 'demonstracao')->value('id');
        if ($organizacaoId === 0 || $db->table('pessoas')->where('organizacao_id', $organizacaoId)->where('nome', 'Ana Beatriz Lima')->exists()) {
            return;
        }

        $db->transaction(function () use ($db, $organizacaoId): void {
            $sede = (int) $db->table('igrejas')->where('organizacao_id', $organizacaoId)->orderBy('id')->value('id');
            $regionalId = $this->inserir($db, 'regionais', ['organizacao_id' => $organizacaoId, 'nome' => 'Regional Sul']);
            $norte = $this->inserir($db, 'igrejas', ['organizacao_id' => $organizacaoId, 'regional_id' => $regionalId, 'nome' => 'Igreja Norte']);
            $leste = $this->inserir($db, 'igrejas', ['organizacao_id' => $organizacaoId, 'regional_id' => $regionalId, 'nome' => 'Igreja Leste']);
            $db->table('igrejas')->where('id', $sede)->update(['regional_id' => $regionalId]);

            $listas = $this->listas($db, $organizacaoId);
            $hoje = Carbon::now('America/Sao_Paulo')->startOfDay();

            // nome, igreja, vínculo, situação, sexo, nascimento, extras
            $pessoas = [
                // Aniversariantes desta semana e do mês
                ['Ana Beatriz Lima', $sede, 'membro', null, 'F', $hoje->copy()->subYears(34)->addDays(1), ['matricula' => '0001', 'tipo' => 'Membro pleno', 'batismo' => $hoje->copy()->subYears(8)]],
                ['Carlos Eduardo Souza', $sede, 'membro', null, 'M', $hoje->copy()->subYears(41)->addDays(3), ['matricula' => '0002', 'tipo' => 'Membro pleno', 'casamento' => $hoje->copy()->subYears(12)->addDays(2), 'e_lider' => true]],
                ['Mariana Costa', $sede, 'membro', null, 'F', $hoje->copy()->subYears(29)->addDays(5), ['matricula' => '0003', 'tipo' => 'Cooperadora']],
                ['João Pedro Almeida', $norte, 'frequentador', null, 'M', $hoje->copy()->subYears(22)->addDays(6), []],
                ['Fernanda Ribeiro', $norte, 'membro', null, 'F', $hoje->copy()->subYears(37), ['matricula' => '0004', 'tipo' => 'Membro pleno', 'casamento' => $hoje->copy()->subYears(9)->addDays(4)]],
                // Novos convertidos recentes
                ['Lucas Martins', $sede, 'visitante', null, 'M', $hoje->copy()->subYears(19), ['conversao' => $hoje->copy()->subDays(6), 'novo' => true, 'canal' => 'Culto de domingo']],
                ['Patrícia Gomes', $sede, 'frequentador', null, 'F', $hoje->copy()->subYears(31), ['conversao' => $hoje->copy()->subDays(14), 'novo' => true, 'canal' => 'Convite de amigo']],
                ['Rafael Teixeira', $leste, 'visitante', null, 'M', $hoje->copy()->subYears(26), ['conversao' => $hoje->copy()->subDays(21), 'novo' => true, 'canal' => 'Evento especial']],
                // Famílias
                ['Roberto Nogueira', $leste, 'membro', null, 'M', $hoje->copy()->subYears(52), ['matricula' => '0005', 'tipo' => 'Membro pleno', 'e_pastor' => true, 'casamento' => $hoje->copy()->subYears(27)->addMonths(2)]],
                ['Helena Nogueira', $leste, 'membro', null, 'F', $hoje->copy()->subYears(50), ['matricula' => '0006', 'tipo' => 'Membro pleno', 'casamento' => $hoje->copy()->subYears(27)->addMonths(2)]],
                ['Davi Nogueira', $leste, 'frequentador', null, 'M', $hoje->copy()->subYears(14), []],
                // Inativos
                ['Sérgio Menezes', $sede, 'membro', 'inativa', 'M', $hoje->copy()->subYears(60), ['matricula' => '0007', 'tipo' => 'Membro pleno']],
                ['Tânia Barbosa', $norte, 'frequentador', 'inativa', 'F', $hoje->copy()->subYears(45), []],
                // Duplicadas (demonstração de mesclagem)
                ['Maria Souza', $sede, 'frequentador', null, 'F', $hoje->copy()->subYears(40)->addMonths(3), []],
                ['Maria de Souza', $sede, 'visitante', null, 'F', $hoje->copy()->subYears(40)->addMonths(3), []],
                // Ficha incompleta (sem sexo, nascimento, contato)
                ['Bruno Carvalho', $norte, 'membro', null, null, null, ['matricula' => '0008', 'tipo' => 'Cooperador']],
                ['Vanessa Pires', $sede, 'frequentador', null, null, null, []],
                // Na lixeira
                ['Pessoa Cadastrada por Engano', $sede, 'visitante', null, null, null, ['lixeira' => true]],
            ];

            $ids = [];
            foreach ($pessoas as [$nome, $igrejaId, $vinculo, $situacao, $sexo, $nascimento, $extra]) {
                $ids[$nome] = $this->inserir($db, 'pessoas', array_filter([
                    'organizacao_id' => $organizacaoId,
                    'igreja_id' => $igrejaId,
                    'nome' => $nome,
                    'nome_busca' => Str::lower(Str::ascii($nome)),
                    'sexo' => $sexo,
                    'nascimento' => $nascimento?->toDateString(),
                    'vinculo' => $vinculo,
                    'situacao' => $situacao,
                    'matricula' => $extra['matricula'] ?? null,
                    'tipo_membro_id' => isset($extra['tipo']) ? ($listas['tipo_membro'][$extra['tipo']] ?? null) : null,
                    'data_casamento' => isset($extra['casamento']) ? $extra['casamento']->toDateString() : null,
                    'estado_civil' => isset($extra['casamento']) ? 'casado' : null,
                    'batismo_data' => isset($extra['batismo']) ? $extra['batismo']->toDateString() : null,
                    'aceitou_jesus' => isset($extra['conversao']) ? true : null,
                    'conversao_data' => isset($extra['conversao']) ? $extra['conversao']->toDateString() : null,
                    'conversao_canal' => $extra['canal'] ?? null,
                    'novo_convertido' => $extra['novo'] ?? null,
                    'e_lider' => $extra['e_lider'] ?? null,
                    'e_pastor' => $extra['e_pastor'] ?? null,
                    'entrada_em' => $vinculo === 'membro' ? $hoje->copy()->subYears(5)->toDateString() : null,
                    'excluida_em' => isset($extra['lixeira']) ? now() : null,
                    'exclusao_motivo' => isset($extra['lixeira']) ? 'Cadastro duplicado por engano' : null,
                ], static fn ($valor) => $valor !== null));
            }

            $this->contatos($db, $organizacaoId, $ids);
            $this->relacionamentos($db, $organizacaoId, $ids);
            $this->funcoes($db, $organizacaoId, $ids, $listas, $hoje);
            $this->secretaria($db, $organizacaoId, $norte, $ids);
        });
    }

    /** @return array<string, array<string, int>> lista → nome → id */
    private function listas(\Illuminate\Database\Connection $db, int $organizacaoId): array
    {
        $catalogo = [
            'tipo_membro' => ['Membro pleno', 'Cooperador', 'Cooperadora'],
            'funcao' => ['Diácono', 'Líder de louvor', 'Professor da EBD', 'Tesoureiro'],
            'como_chegou' => ['Convite de amigo', 'Redes sociais', 'Evento especial'],
            'motivo_inativacao' => ['Mudança de cidade', 'Afastamento', 'Falecimento'],
            'motivo_reativacao' => ['Retorno à comunhão'],
            'motivo_vinculo' => ['Decisão de fé', 'Transferência de outra igreja'],
        ];
        $mapa = [];
        foreach ($catalogo as $lista => $nomes) {
            foreach ($nomes as $ordem => $nome) {
                $existente = $db->table('listas_valores')->where('organizacao_id', $organizacaoId)->where('lista', $lista)->where('nome', $nome)->value('id');
                $mapa[$lista][$nome] = (int) ($existente ?? $this->inserir($db, 'listas_valores', [
                    'organizacao_id' => $organizacaoId, 'lista' => $lista, 'nome' => $nome, 'ativo' => true, 'ordem' => $ordem + 1,
                ]));
            }
        }

        return $mapa;
    }

    /** @param  array<string, int>  $ids */
    private function contatos(\Illuminate\Database\Connection $db, int $organizacaoId, array $ids): void
    {
        $celular = 11990000100;
        foreach ($ids as $nome => $pessoaId) {
            if (in_array($nome, ['Bruno Carvalho', 'Vanessa Pires', 'Pessoa Cadastrada por Engano'], true)) {
                continue;
            }
            $primeiro = Str::lower(Str::ascii(Str::before($nome, ' ')));
            $this->inserir($db, 'pessoa_contatos', [
                'organizacao_id' => $organizacaoId, 'pessoa_id' => $pessoaId, 'tipo' => 'celular',
                'valor' => '+55'.$celular++, 'e_whatsapp' => true, 'principal' => true,
            ]);
            $this->inserir($db, 'pessoa_contatos', [
                'organizacao_id' => $organizacaoId, 'pessoa_id' => $pessoaId, 'tipo' => 'email',
                'valor' => $primeiro.$pessoaId.'@exemplo.test', 'e_whatsapp' => false, 'principal' => false,
            ]);
        }
    }

    /** @param  array<string, int>  $ids */
    private function relacionamentos(\Illuminate\Database\Connection $db, int $organizacaoId, array $ids): void
    {
        // Cada vínculo é gravado nos dois sentidos, com o mesmo par_uuid.
        $pares = [
            ['Roberto Nogueira', 'Helena Nogueira', 'conjuge', 'conjuge'],
            ['Roberto Nogueira', 'Davi Nogueira', 'pai_mae', 'filho'],
            ['Helena Nogueira', 'Davi Nogueira', 'pai_mae', 'filho'],
            ['Carlos Eduardo Souza', 'Ana Beatriz Lima', 'irmao', 'irmao'],
        ];
        foreach ($pares as [$a, $b, $tipoAB, $tipoBA]) {
            $par = (string) Str::uuid();
            $this->inserir($db, 'relacionamentos', ['organizacao_id' => $organizacaoId, 'pessoa_id' => $ids[$a], 'relacionada_id' => $ids[$b], 'tipo' => $tipoAB, 'par_uuid' => $par]);
            $this->inserir($db, 'relacionamentos', ['organizacao_id' => $organizacaoId, 'pessoa_id' => $ids[$b], 'relacionada_id' => $ids[$a], 'tipo' => $tipoBA, 'par_uuid' => $par]);
        }
    }

    /**
     * @param  array<string, int>  $ids
     * @param  array<string, array<string, int>>  $listas
     */
    private function funcoes(\Illuminate\Database\Connection $db, int $organizacaoId, array $ids, array $listas, Carbon $hoje): void
    {
        $atribuicoes = [
            ['Carlos Eduardo Souza', 'Diácono'], ['Mariana Costa', 'Líder de louvor'],
            ['Fernanda Ribeiro', 'Professor da EBD'], ['Ana Beatriz Lima', 'Tesoureiro'],
        ];
        foreach ($atribuicoes as [$nome, $funcao]) {
            $this->inserir($db, 'pessoa_funcoes', [
                'organizacao_id' => $organizacaoId, 'pessoa_id' => $ids[$nome],
                'funcao_id' => $listas['funcao'][$funcao], 'desde' => $hoje->copy()->subYears(2)->toDateString(),
            ]);
        }
    }

    /**
     * Secretária da Igreja Norte (alcance restrito à igreja, sem dados sensíveis) com um pedido de
     * permissão pendente: mostra escopo, bloqueio de campos e a fila de aprovação.
     *
     * @param  array<string, int>  $ids
     */
    private function secretaria(\Illuminate\Database\Connection $db, int $organizacaoId, int $norte, array $ids): void
    {
        $contaId = $this->inserir($db, 'contas', [
            'email' => 'secretaria@oikora.test',
            'celular' => '+5511999990002',
            'password' => Hash::make(self::SENHA),
            'estado' => 'ativa',
        ]);
        $pessoaId = $this->inserir($db, 'pessoas', [
            'organizacao_id' => $organizacaoId, 'igreja_id' => $norte, 'nome' => 'Secretaria Norte',
            'nome_busca' => 'secretaria norte', 'vinculo' => 'membro', 'matricula' => '0009',
        ]);
        $acessoId = $this->inserir($db, 'acessos', [
            'organizacao_id' => $organizacaoId, 'conta_id' => $contaId, 'pessoa_id' => $pessoaId, 'estado' => 'ativo', 'origem' => 'convite',
        ]);
        $papelId = $this->inserir($db, 'papeis', ['organizacao_id' => $organizacaoId, 'nome' => 'Secretaria de igreja', 'sistema' => null]);
        $permissoes = [Permissao::PessoasVer, Permissao::PessoasCriar, Permissao::PessoasEditar, Permissao::ContatosVer, Permissao::ContatosEditar];
        $db->table('papel_permissoes')->insert(array_map(static fn (Permissao $p): array => [
            'organizacao_id' => $organizacaoId, 'papel_id' => $papelId, 'permissao' => $p->value,
        ], $permissoes));
        $this->inserir($db, 'atribuicoes_papel', [
            'organizacao_id' => $organizacaoId, 'acesso_id' => $acessoId, 'papel_id' => $papelId,
            'escopo_tipo' => 'igreja', 'escopo_id' => $norte,
        ]);
        $this->inserir($db, 'solicitacoes_permissao', [
            'organizacao_id' => $organizacaoId, 'solicitante_acesso_id' => $acessoId, 'estado' => 'pendente',
            'justificativa' => 'Preciso exportar a lista de aniversariantes para a campanha do mês.', 'duracao_horas' => 8, 'versao' => 1,
        ]);
    }

    /** @param  array<string, mixed>  $dados */
    private function inserir(\Illuminate\Database\Connection $db, string $tabela, array $dados): int
    {
        return (int) $db->table($tabela)->insertGetId([
            'uuid' => (string) Str::uuid(),
            'created_at' => now(),
            'updated_at' => now(),
            ...$dados,
        ]);
    }
}
