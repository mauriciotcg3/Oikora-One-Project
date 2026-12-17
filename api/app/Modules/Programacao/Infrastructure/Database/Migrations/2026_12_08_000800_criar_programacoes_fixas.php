<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Programação fixa e o mês que cada uma já gerou (OIK-SPEC-0006 T-08; RN-17), sob a RLS por organização. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('programacoes_fixas', function (Blueprint $tabela): void {
            $tabela->id()->generatedAs()->always();
            $tabela->uuid('uuid')->unique();
            $tabela->organizacao();
            $tabela->foreignComposta('igreja_id', 'igrejas');
            $tabela->string('titulo', 120);
            $tabela->string('tipo', 20);
            // 0 (domingo) a 6 (sábado).
            $tabela->smallInteger('dia_semana');
            $tabela->time('inicio');
            $tabela->time('fim')->nullable();
            // `semanal`, ou as semanas do mês separadas por vírgula: `1,3,ultima`.
            $tabela->string('recorrencia', 20);
            $tabela->smallInteger('dia_geracao')->default(1);
            $tabela->boolean('ativa')->default(true);
            $tabela->timestampsTz();

            $tabela->index(['organizacao_id', 'igreja_id']);
        });

        DB::statement(<<<'SQL'
            alter table programacoes_fixas
                add constraint programacoes_fixas_tipo_valido check (tipo in ('culto', 'reuniao', 'evento', 'especial')),
                add constraint programacoes_fixas_horario_valido check (fim is null or fim > inicio),
                add constraint programacoes_fixas_dia_semana_valido check (dia_semana between 0 and 6),
                add constraint programacoes_fixas_dia_geracao_valido check (dia_geracao between 1 and 28),
                add constraint programacoes_fixas_recorrencia_valida check (recorrencia ~ '^(semanal|([1-5]|ultima)(,([1-5]|ultima))*)$')
        SQL);

        // Por programação, e não por igreja: cada uma tem o próprio dia de geração.
        Schema::create('programacao_geracoes', function (Blueprint $tabela): void {
            $tabela->id()->generatedAs()->always();
            $tabela->uuid('uuid')->unique();
            $tabela->organizacao();
            $tabela->foreignComposta('programacao_id', 'programacoes_fixas', 'cascade');
            $tabela->date('mes');
            $tabela->timestampTz('executada_em');
            $tabela->timestampsTz();

            $tabela->unique(['organizacao_id', 'programacao_id', 'mes']);
        });

        Schema::table('cultos', function (Blueprint $tabela): void {
            $tabela->foreign(['organizacao_id', 'programacao_id'])->references(['organizacao_id', 'id'])->on('programacoes_fixas');
        });
    }

    public function down(): void
    {
        Schema::table('cultos', function (Blueprint $tabela): void {
            $tabela->dropForeign(['organizacao_id', 'programacao_id']);
        });
        Schema::dropIfExists('programacao_geracoes');
        Schema::dropIfExists('programacoes_fixas');
    }
};
