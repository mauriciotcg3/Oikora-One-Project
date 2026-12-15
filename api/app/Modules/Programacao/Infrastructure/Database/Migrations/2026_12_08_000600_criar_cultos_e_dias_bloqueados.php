<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Cultos e dias sem culto (OIK-SPEC-0006 T-06; OIK-ADR-0018 §1; RN-16), sob a RLS por organização. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cultos', function (Blueprint $tabela): void {
            $tabela->id()->generatedAs()->always();
            $tabela->uuid('uuid')->unique();
            $tabela->organizacao();
            $tabela->foreignComposta('igreja_id', 'igrejas');
            $tabela->string('titulo', 120);
            $tabela->string('tipo', 20);
            $tabela->date('data');
            $tabela->time('inicio');
            $tabela->time('fim')->nullable();
            $tabela->string('recado', 500)->nullable();
            // Sem FK por enquanto: `programacoes_fixas` nasce na T-08, que adiciona a FK composta.
            $tabela->bigInteger('programacao_id')->nullable();
            $tabela->timestampTz('cancelado_em')->nullable();
            $tabela->timestampsTz();

            $tabela->index(['organizacao_id', 'data', 'igreja_id']);
        });

        Schema::create('dias_bloqueados', function (Blueprint $tabela): void {
            $tabela->id()->generatedAs()->always();
            $tabela->uuid('uuid')->unique();
            $tabela->organizacao();
            // Sem igreja, vale para todas as da organização.
            $tabela->foreignComposta('igreja_id', 'igrejas')->nullable();
            $tabela->date('inicio');
            $tabela->date('fim');
            $tabela->string('motivo', 200);
            $tabela->timestampsTz();

            $tabela->index(['organizacao_id', 'fim']);
        });

        DB::statement(<<<'SQL'
            alter table cultos
                add constraint cultos_tipo_valido check (tipo in ('culto', 'reuniao', 'evento', 'especial')),
                add constraint cultos_horario_valido check (fim is null or fim > inicio)
        SQL);
        DB::statement('alter table dias_bloqueados add constraint dias_bloqueados_periodo_valido check (fim >= inicio and fim - inicio < 62)');
    }

    public function down(): void
    {
        Schema::dropIfExists('dias_bloqueados');
        Schema::dropIfExists('cultos');
    }
};
