<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Funções, habilidades e regras de serviço (OIK-SPEC-0006 T-10; P2 FR-010 a FR-012), sob a RLS por organização. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('funcoes_ministerio', function (Blueprint $tabela): void {
            $tabela->id()->generatedAs()->always();
            $tabela->uuid('uuid')->unique();
            $tabela->organizacao();
            $tabela->foreignComposta('ministerio_id', 'ministerios', 'cascade');
            $tabela->string('nome', 80);
            $tabela->string('descricao', 500)->nullable();
            $tabela->smallInteger('qtd_padrao')->default(1);
            $tabela->smallInteger('ordem');
            $tabela->string('icone', 40)->nullable();
            $tabela->text('roteiro')->nullable();
            $tabela->smallInteger('chegada_min')->nullable();
            $tabela->boolean('ativa')->default(true);
            $tabela->timestampsTz();

            $tabela->index(['organizacao_id', 'ministerio_id']);
        });

        Schema::create('habilidades', function (Blueprint $tabela): void {
            $tabela->id()->generatedAs()->always();
            $tabela->uuid('uuid')->unique();
            $tabela->organizacao();
            $tabela->foreignComposta('membro_ministerio_id', 'membros_ministerio', 'cascade');
            $tabela->foreignComposta('funcao_id', 'funcoes_ministerio', 'cascade');
            $tabela->string('nivel', 20);
            $tabela->date('promocao_adiada_ate')->nullable();
            $tabela->timestampsTz();

            $tabela->unique(['organizacao_id', 'membro_ministerio_id', 'funcao_id'], 'habilidades_membro_funcao_unica');
            $tabela->index(['organizacao_id', 'funcao_id']);
        });

        Schema::create('regras_servico', function (Blueprint $tabela): void {
            $tabela->id()->generatedAs()->always();
            $tabela->uuid('uuid')->unique();
            $tabela->organizacao();
            $tabela->foreignComposta('pessoa_id', 'pessoas', 'cascade');
            $tabela->smallInteger('max_mes')->nullable();
            $tabela->boolean('um_por_dia')->default(false);
            $tabela->bigInteger('par_pessoa_id')->nullable();
            $tabela->timestampsTz();

            $tabela->unique(['organizacao_id', 'pessoa_id']);
        });

        DB::statement(<<<'SQL'
            alter table funcoes_ministerio
                add constraint funcoes_ministerio_qtd_valida check (qtd_padrao > 0),
                add constraint funcoes_ministerio_chegada_valida check (chegada_min >= 0)
        SQL);
        DB::statement("alter table habilidades add constraint habilidades_nivel_valido check (nivel in ('apta', 'aprendiz'))");
        // Apagar a ficha do par não derruba a regra da outra Pessoa.
        DB::statement(<<<'SQL'
            alter table regras_servico
                add column dias_semana smallint[] not null default '{}',
                add column periodos text[] not null default '{}',
                add constraint regras_servico_par foreign key (organizacao_id, par_pessoa_id)
                    references pessoas (organizacao_id, id) on delete set null (par_pessoa_id),
                add constraint regras_servico_par_valido check (par_pessoa_id <> pessoa_id),
                add constraint regras_servico_max_valido check (max_mes > 0),
                add constraint regras_servico_dias_validos check (dias_semana <@ array[0, 1, 2, 3, 4, 5, 6]::smallint[]),
                add constraint regras_servico_periodos_validos check (periodos <@ array['manha', 'tarde', 'noite'])
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('regras_servico');
        Schema::dropIfExists('habilidades');
        Schema::dropIfExists('funcoes_ministerio');
    }
};
