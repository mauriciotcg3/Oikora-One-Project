<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Estrutura das Escalas (OIK-SPEC-0006 T-07; OIK-ADR-0017 §1), sob a RLS por organização. Ocupação e
 * participação guardam o histórico: a vigente é a de `ate` nulo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ministerios', function (Blueprint $tabela): void {
            $tabela->id()->generatedAs()->always();
            $tabela->uuid('uuid')->unique();
            $tabela->organizacao();
            $tabela->foreignComposta('igreja_id', 'igrejas');
            $tabela->bigInteger('ministerio_pai_id')->nullable();
            $tabela->string('nome', 80);
            $tabela->string('descricao', 500)->nullable();
            $tabela->string('cor', 7)->nullable();
            $tabela->boolean('troca_aprovacao')->default(false);
            $tabela->boolean('usa_repertorio')->default(false);
            $tabela->boolean('ativo')->default(true);
            $tabela->timestampsTz();

            $tabela->index(['organizacao_id', 'ministerio_pai_id']);
        });

        DB::statement('create unique index ministerios_nome_unico on ministerios (organizacao_id, igreja_id, lower(nome))');

        // Um nível só (RN-02), garantido pelo banco: o pai precisa ser da mesma igreja e não ser, ele mesmo, um
        // sub-ministério. As colunas geradas existem só para a FK conferir isso.
        DB::statement(<<<'SQL'
            alter table ministerios
                add column e_sub boolean not null generated always as (ministerio_pai_id is not null) stored,
                add column pai_e_sub boolean generated always as (case when ministerio_pai_id is not null then false end) stored,
                add constraint ministerios_para_pai unique (organizacao_id, igreja_id, id, e_sub),
                add constraint ministerios_pai_de_um_nivel foreign key (organizacao_id, igreja_id, ministerio_pai_id, pai_e_sub)
                    references ministerios (organizacao_id, igreja_id, id, e_sub),
                add constraint ministerios_cor_valida check (cor ~ '^#[0-9a-f]{6}$')
        SQL);

        Schema::create('cargos_ministerio', function (Blueprint $tabela): void {
            $tabela->id()->generatedAs()->always();
            $tabela->uuid('uuid')->unique();
            $tabela->organizacao();
            $tabela->foreignComposta('ministerio_id', 'ministerios', 'cascade');
            $tabela->string('nome', 80);
            $tabela->boolean('lideranca');
            $tabela->timestampsTz();

            $tabela->index(['organizacao_id', 'ministerio_id']);
        });

        Schema::create('ocupacoes_cargo', function (Blueprint $tabela): void {
            $tabela->id()->generatedAs()->always();
            $tabela->uuid('uuid')->unique();
            $tabela->organizacao();
            $tabela->foreignComposta('cargo_id', 'cargos_ministerio', 'cascade');
            // Apagar a ficha de vez (mesclagem vencida, remoção LGPD) leva junto o que é dela aqui.
            $tabela->foreignComposta('pessoa_id', 'pessoas', 'cascade');
            $tabela->timestampTz('desde');
            $tabela->timestampTz('ate')->nullable();
            $tabela->timestampsTz();

            $tabela->index(['organizacao_id', 'pessoa_id']);
        });
        DB::statement('create unique index ocupacoes_cargo_vigente_unica on ocupacoes_cargo (organizacao_id, cargo_id) where ate is null');

        Schema::create('membros_ministerio', function (Blueprint $tabela): void {
            $tabela->id()->generatedAs()->always();
            $tabela->uuid('uuid')->unique();
            $tabela->organizacao();
            $tabela->foreignComposta('ministerio_id', 'ministerios', 'cascade');
            $tabela->foreignComposta('pessoa_id', 'pessoas', 'cascade');
            $tabela->timestampTz('desde');
            $tabela->timestampTz('ate')->nullable();
            $tabela->timestampsTz();

            $tabela->index(['organizacao_id', 'pessoa_id']);
        });
        DB::statement('create unique index membros_ministerio_vigente_unico on membros_ministerio (organizacao_id, ministerio_id, pessoa_id) where ate is null');
    }

    public function down(): void
    {
        Schema::dropIfExists('membros_ministerio');
        Schema::dropIfExists('ocupacoes_cargo');
        Schema::dropIfExists('cargos_ministerio');
        Schema::dropIfExists('ministerios');
    }
};
