<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pedido de vínculo à igreja (OIK-ADR-0003 §2, §6; OIK-SPEC-0006 T-05), sob a RLS por organização.
 *
 * Duas vias estreitas: a conta lê os próprios pedidos em todas as organizações, sem contexto; e a
 * organização lê o contato de quem pediu, que a RLS de `contas` esconde de quem ainda não tem acesso. Essa
 * segunda vale só enquanto o pedido está pendente e por 7 dias depois da decisão (para o aviso sair).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pedidos_vinculo', function (Blueprint $tabela): void {
            $tabela->id()->generatedAs()->always();
            $tabela->uuid('uuid')->unique();
            $tabela->organizacao();
            $tabela->foreignComposta('igreja_id', 'igrejas');
            $tabela->foreignId('conta_id')->index()->constrained('contas');
            $tabela->string('nome');
            $tabela->date('nascimento')->nullable();
            $tabela->string('mensagem', 500)->nullable();
            $tabela->string('estado', 20)->default('pendente');
            $tabela->string('motivo', 500)->nullable();
            // A Pessoa ligada é a do acesso: mesclar fichas muda só o acesso.
            $tabela->foreignComposta('acesso_id', 'acessos')->nullable();
            $tabela->timestampTz('decidido_em')->nullable();
            $tabela->foreignComposta('decidido_por_acesso_id', 'acessos')->nullable();
            $tabela->timestampsTz();

            $tabela->index(['organizacao_id', 'igreja_id', 'estado']);
        });

        DB::statement(<<<'SQL'
            alter table pedidos_vinculo
                add constraint pedidos_vinculo_estado_valido check (estado in ('pendente', 'aprovado', 'recusado')),
                add constraint pedidos_vinculo_decisao_coerente check (
                    (estado = 'pendente') = (decidido_em is null)
                    and (estado = 'aprovado') = (acesso_id is not null)
                )
        SQL);
        DB::statement("create unique index pedidos_vinculo_pendente_unico on pedidos_vinculo (organizacao_id, conta_id) where estado = 'pendente'");

        DB::unprepared(<<<'SQL'
            create or replace function identidade_pedidos_de_vinculo_da_conta(p_conta_id bigint)
            returns table (uuid uuid, igreja_uuid uuid, igreja_nome text, estado text, motivo text, pedido_em timestamptz, decidido_em timestamptz)
            language sql stable security definer set search_path = public, pg_temp as $$
                select p.uuid, i.uuid, i.nome::text, p.estado::text, p.motivo::text, p.created_at, p.decidido_em
                from pedidos_vinculo p
                join igrejas i on i.id = p.igreja_id
                where p.conta_id = p_conta_id
                order by p.id desc
                limit 20
            $$;

            create or replace function identidade_contatos_de_quem_pediu(p_contas bigint[])
            returns table (conta_id bigint, email text, celular text, email_verificado boolean, celular_verificado boolean)
            language sql stable security definer set search_path = public, pg_temp as $$
                select c.id, c.email::text, c.celular::text, c.email_verificado_em is not null, c.celular_verificado_em is not null
                from contas c
                where c.id = any(p_contas)
                  and exists (
                      select 1 from pedidos_vinculo p
                      where p.conta_id = c.id
                        and p.organizacao_id = app_organizacao_atual()
                        and (p.estado = 'pendente' or p.decidido_em > now() - interval '7 days')
                  )
            $$;

            revoke all on function identidade_pedidos_de_vinculo_da_conta(bigint) from public;
            revoke all on function identidade_contatos_de_quem_pediu(bigint[]) from public;
            grant execute on function identidade_pedidos_de_vinculo_da_conta(bigint) to oikora_app;
            grant execute on function identidade_contatos_de_quem_pediu(bigint[]) to oikora_app;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            drop function if exists identidade_contatos_de_quem_pediu(bigint[]);
            drop function if exists identidade_pedidos_de_vinculo_da_conta(bigint);
        SQL);
        Schema::dropIfExists('pedidos_vinculo');
    }
};
