<?php

use App\Modules\Avisos\Application\MensagemDeAviso;
use App\Modules\Avisos\Application\TextosDaCaixa;
use App\Modules\Avisos\Contracts\Avisos;
use App\Modules\Avisos\Contracts\Destinatario;
use App\Modules\Avisos\Contracts\Referencia;
use App\Modules\Avisos\Domain\TipoAviso;
use App\Modules\Avisos\Infrastructure\Canais\MetaWhatsApp\MetaWhatsAppFalso;
use App\Modules\Avisos\Infrastructure\TextosDeAviso;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Avisos das escalas (OIK-SPEC-0006 T-03; OIK-ADR-0019 §4, §5; OIK-ADR-0008 §7). */
const AVISOS_DAS_ESCALAS = [
    'servico.vinculo_decidido',
    'servico.escala_publicada', 'servico.escala_lembrete', 'servico.escala_cobranca', 'servico.escala_recusa_lider',
    'servico.escala_sem_resposta_lider', 'servico.escala_cancelada',
    'servico.vaga_aberta', 'servico.pesquisa_disponibilidade',
    'servico.troca_proposta', 'servico.troca_aceita', 'servico.troca_expirada', 'servico.troca_aprovacao',
    'servico.cargo_atribuido', 'servico.cargo_retirado', 'servico.delegacao_concedida', 'servico.delegacao_retirada',
    'servico.pedido_servir', 'servico.pedido_servir_decidido',
    'servico.aviso_ministerio', 'servico.agradecimento', 'servico.aniversario_equipe', 'servico.parabens',
    'servico.piloto', 'servico.resumo_semanal', 'servico.relatorio_mensal',
    'servico.clima_aberta', 'servico.clima_lembrete', 'servico.pessoa_saiu_escala',
];

/** Conta com Pessoa, e-mail e WhatsApp, numa organização com número ativo, às 10h. */
function cenarioDeAvisos(object $teste): void
{
    $teste->org = criarOrganizacao('Igreja Central');
    $teste->conta = criarContaVerificada(['email' => 'joana@exemplo.test', 'celular' => '+5511912340000']);
    criarAcesso($teste->org, $teste->conta, criarPessoa($teste->org, criarIgreja($teste->org), ['nome' => 'Joana Voluntária']));
    ligarNumeroWhatsApp($teste->org);
    test()->travelTo(Carbon::now('America/Sao_Paulo')->setTime(10, 0));
}

function avisarEscala(object $teste, TipoAviso $tipo, ?string $destino = null, string $referencia = 'r1'): void
{
    noContexto($teste->org, null, fn () => app(Avisos::class)->registrar($tipo, [Destinatario::conta($teste->conta, destino: $destino)], new Referencia('item_escala', $referencia)));
}

it('cobre todos os tipos de serviço do catálogo, sem sobrar nem faltar', function (): void {
    $antigos = ['servico.transferencia_solicitada', 'servico.transferencia_decidida', 'servico.exportacao_pronta', 'servico.limite_whatsapp_alerta', 'servico.limite_whatsapp_atingido'];
    $doCatalogo = array_filter(array_map(fn (TipoAviso $t): string => $t->value, TipoAviso::cases()), fn (string $t): bool => str_starts_with($t, 'servico.'));

    expect(array_values(array_diff($doCatalogo, $antigos)))->toEqualCanonicalizing(AVISOS_DAS_ESCALAS);
});

it('é aviso de serviço: WhatsApp, depois e-mail, só de dia', function (): void {
    foreach (AVISOS_DAS_ESCALAS as $valor) {
        $tipo = TipoAviso::from($valor);

        expect($tipo->categoria())->toBe('servico', $valor)
            ->and($tipo->canais())->toBe(['whatsapp', 'email'], $valor)
            ->and($tipo->esperaJanelaDiurna())->toBeTrue($valor)
            ->and(strlen($valor))->toBeLessThanOrEqual(60, $valor);
    }
});

it('tem texto próprio na caixa e no e-mail', function (): void {
    foreach (AVISOS_DAS_ESCALAS as $valor) {
        $tipo = TipoAviso::from($valor);
        $caixa = TextosDaCaixa::do($tipo, 'Igreja Central');
        $email = TextosDeAviso::dados(new MensagemDeAviso($tipo, 'email', 'x@exemplo.test', $tipo->destinoPadrao(), 'chave', nomeOrganizacao: 'Igreja Central'));

        expect($caixa['titulo'])->not->toBe('', $valor)
            ->and($caixa['texto'])->toContain('Igreja Central')
            ->and($caixa['acao'])->not->toBe('', $valor)
            ->and($email['assunto'])->toBe("{$caixa['titulo']} — Igreja Central")
            ->and($email['texto'])->toBe($caixa['texto']);
    }
});

it('não repete título entre os avisos das escalas', function (): void {
    $titulos = array_map(fn (string $valor): string => TextosDaCaixa::do(TipoAviso::from($valor), 'X')['titulo'], AVISOS_DAS_ESCALAS);

    expect(array_unique($titulos))->toHaveCount(count(AVISOS_DAS_ESCALAS));
});

it('leva sempre para a área do membro, onde é preciso entrar', function (): void {
    cenarioDeAvisos($this);

    foreach (AVISOS_DAS_ESCALAS as $valor) {
        $tipo = TipoAviso::from($valor);
        avisarEscala($this, $tipo);

        expect($tipo->destinoPadrao())->toMatch('#^/membro(/|$)#')
            ->and(DB::connection('pgsql_dono')->table('avisos')->where('tipo', $valor)->value('destino'))->toBe($tipo->destinoPadrao());
    }
});

it('respeita o destino mais específico de quem avisa', function (): void {
    cenarioDeAvisos($this);

    avisarEscala($this, TipoAviso::EscalaPublicada, '/membro/escalas/abc');

    expect(DB::connection('pgsql_dono')->table('avisos')->value('destino'))->toBe('/membro/escalas/abc');
});

it('não guarda nome, telefone nem e-mail no aviso', function (): void {
    cenarioDeAvisos($this);
    avisarEscala($this, TipoAviso::EscalaPublicada);

    // Coluna nova em `avisos` passa por aqui: só entra dado que não identifica a Pessoa.
    expect(Schema::connection('pgsql_dono')->getColumnListing('avisos'))->toEqualCanonicalizing([
        'id', 'uuid', 'organizacao_id', 'tipo', 'conta_id', 'pessoa_id', 'destinatario', 'referencia_tipo', 'referencia_id',
        'chave', 'destino', 'lido_em', 'created_at', 'updated_at',
    ]);

    $aviso = json_encode(DB::connection('pgsql_dono')->table('avisos')->first(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    expect($aviso)->not->toContain('Joana')->not->toContain('joana@')->not->toContain('912340000');
});

it('sai por e-mail quando o limite mensal de WhatsApp acabou', function (): void {
    cenarioDeAvisos($this);
    DB::connection('pgsql_dono')->table('organizacoes')->where('id', $this->org)->update(['limite_whatsapp_mensal' => 1]);

    avisarEscala($this, TipoAviso::EscalaPublicada, referencia: 'r1');
    avisarEscala($this, TipoAviso::EscalaLembrete, referencia: 'r2');

    $canais = DB::connection('pgsql_dono')->table('envios as e')->join('avisos as a', 'a.id', '=', 'e.aviso_id')
        ->whereIn('a.referencia_id', ['r1', 'r2'])->where('a.conta_id', $this->conta)->orderBy('a.id')->pluck('e.canal')->all();

    expect($canais)->toBe(['whatsapp', 'email'])
        ->and(app(MetaWhatsAppFalso::class)->avisosEnviados)->toHaveCount(1);
});
