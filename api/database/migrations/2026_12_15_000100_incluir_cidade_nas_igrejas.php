<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Cidade da igreja, opcional, e a busca pública que a mostra: sem ela, igrejas de mesmo nome ficam iguais
 * para quem pede vínculo (OIK-SPEC-0006 T-05).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            alter table igrejas add column cidade varchar(120);

            drop function organizacao_buscar_igrejas_publicas(text, integer);

            create function organizacao_buscar_igrejas_publicas(p_termo text, p_limite integer)
            returns table (igreja_uuid uuid, igreja_nome text, igreja_cidade text)
            language sql stable security definer set search_path = public, pg_temp as $$
                select i.uuid, i.nome::text, i.cidade::text
                from igrejas i
                join organizacoes o on o.id = i.organizacao_id
                where o.estado in ('ativa', 'em_migracao')
                  and position(lower(unaccent(p_termo)) in lower(unaccent(i.nome))) > 0
                order by i.nome, i.cidade, i.id
                limit p_limite
            $$;

            revoke all on function organizacao_buscar_igrejas_publicas(text, integer) from public;
            grant execute on function organizacao_buscar_igrejas_publicas(text, integer) to oikora_app;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            drop function organizacao_buscar_igrejas_publicas(text, integer);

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

            revoke all on function organizacao_buscar_igrejas_publicas(text, integer) from public;
            grant execute on function organizacao_buscar_igrejas_publicas(text, integer) to oikora_app;

            alter table igrejas drop column cidade;
        SQL);
    }
};
