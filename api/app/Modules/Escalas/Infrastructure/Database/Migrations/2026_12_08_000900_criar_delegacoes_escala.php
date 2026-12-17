<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Delegação de "criar escala" (OIK-SPEC-0006 T-09; OIK-ADR-0017 §1; RN-05). A vigente é a de `retirada_em` nulo. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delegacoes_escala', function (Blueprint $tabela): void {
            $tabela->id()->generatedAs()->always();
            $tabela->uuid('uuid')->unique();
            $tabela->organizacao();
            $tabela->foreignComposta('ministerio_id', 'ministerios', 'cascade');
            $tabela->foreignComposta('pessoa_id', 'pessoas', 'cascade');
            $tabela->bigInteger('concedida_por_id')->nullable();
            $tabela->timestampTz('concedida_em');
            $tabela->timestampTz('retirada_em')->nullable();
            $tabela->timestampsTz();

            $tabela->index(['organizacao_id', 'pessoa_id']);
        });

        DB::statement('create unique index delegacoes_escala_vigente_unica on delegacoes_escala (organizacao_id, ministerio_id, pessoa_id) where retirada_em is null');
        // Apagar a ficha de quem concedeu não derruba a delegação de outra Pessoa.
        DB::statement(<<<'SQL'
            alter table delegacoes_escala add constraint delegacoes_escala_concedida_por foreign key (organizacao_id, concedida_por_id)
                references pessoas (organizacao_id, id) on delete set null (concedida_por_id)
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('delegacoes_escala');
    }
};
