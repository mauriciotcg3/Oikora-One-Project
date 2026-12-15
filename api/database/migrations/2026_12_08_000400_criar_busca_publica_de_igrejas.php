<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Vias estreitas do auto-cadastro (OIK-ADR-0003 §6; OIK-SPEC-0006 T-05): quem ainda não tem acesso acha a
 * igreja antes de existir contexto de RLS. A busca devolve só uuid e nome; os ids internos saem apenas na
 * localização por uuid, usada para derivar a organização do pedido.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            -- O migrate:fresh não apaga funções, e a versão com a cidade (2026_12_15_000100) tem outro retorno.
            drop function if exists organizacao_buscar_igrejas_publicas(text, integer);

            create function organizacao_buscar_igrejas_publicas(p_termo text, p_limite integer)
            returns table (igreja_uuid uuid, igreja_nome text)
            language sql stable security definer set search_path = public, pg_temp as $$
                select i.uuid, i.nome::text
                from igrejas i
                join organizacoes o on o.id = i.organizacao_id
                where o.estado in ('ativa', 'em_migracao')
                  and position(lower(unaccent(p_termo)) in lower(unaccent(i.nome))) > 0
                order by i.nome, i.id
                limit p_limite
            $$;

            create or replace function organizacao_localizar_igreja_publica(p_uuid uuid)
            returns table (igreja_id bigint, organizacao_id bigint, igreja_nome text)
            language sql stable security definer set search_path = public, pg_temp as $$
                select i.id, i.organizacao_id, i.nome::text
                from igrejas i
                join organizacoes o on o.id = i.organizacao_id
                where i.uuid = p_uuid and o.estado in ('ativa', 'em_migracao')
            $$;

            revoke all on function organizacao_buscar_igrejas_publicas(text, integer) from public;
            revoke all on function organizacao_localizar_igreja_publica(uuid) from public;
            grant execute on function organizacao_buscar_igrejas_publicas(text, integer) to oikora_app;
            grant execute on function organizacao_localizar_igreja_publica(uuid) to oikora_app;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            drop function if exists organizacao_localizar_igreja_publica(uuid);
            drop function if exists organizacao_buscar_igrejas_publicas(text, integer);
        SQL);
    }
};
