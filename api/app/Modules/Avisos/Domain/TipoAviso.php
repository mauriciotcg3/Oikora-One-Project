<?php

namespace App\Modules\Avisos\Domain;

/**
 * Catálogo de tipos de aviso desta Spec (OIK-ADR-0008 §1, §12; plan.md §3.6). Códigos não passam por
 * aqui: têm a via estreita da fila `codigos`. Cada tipo define categoria, obrigatoriedade, canais e ordem,
 * janela diurna e reenvio pelo próximo canal (RN-21).
 */
enum TipoAviso: string
{
    case ConvitePainel = 'convite.painel';
    case TransferenciaSolicitada = 'servico.transferencia_solicitada';
    case TransferenciaDecidida = 'servico.transferencia_decidida';
    case ExportacaoPronta = 'servico.exportacao_pronta';
    // Limite mensal de WhatsApp (OIK-ADR-0008 §16): 80% e 100%, para quem configura a organização.
    case LimiteWhatsappAlerta = 'servico.limite_whatsapp_alerta';
    case LimiteWhatsappAtingido = 'servico.limite_whatsapp_atingido';
    // Escalas e área do membro (OIK-ADR-0019 §4; OIK-SPEC-0006 T-03).
    case VinculoDecidido = 'servico.vinculo_decidido';
    case EscalaPublicada = 'servico.escala_publicada';
    case EscalaLembrete = 'servico.escala_lembrete';
    case EscalaCobranca = 'servico.escala_cobranca';
    case EscalaRecusaLider = 'servico.escala_recusa_lider';
    case EscalaSemRespostaLider = 'servico.escala_sem_resposta_lider';
    case EscalaCancelada = 'servico.escala_cancelada';
    case VagaAberta = 'servico.vaga_aberta';
    case PesquisaDisponibilidade = 'servico.pesquisa_disponibilidade';
    case TrocaProposta = 'servico.troca_proposta';
    case TrocaAceita = 'servico.troca_aceita';
    case TrocaExpirada = 'servico.troca_expirada';
    case TrocaAprovacao = 'servico.troca_aprovacao';
    case CargoAtribuido = 'servico.cargo_atribuido';
    case CargoRetirado = 'servico.cargo_retirado';
    case DelegacaoConcedida = 'servico.delegacao_concedida';
    case DelegacaoRetirada = 'servico.delegacao_retirada';
    case PedidoServir = 'servico.pedido_servir';
    case PedidoServirDecidido = 'servico.pedido_servir_decidido';
    case AvisoMinisterio = 'servico.aviso_ministerio';
    case Agradecimento = 'servico.agradecimento';
    case AniversarioEquipe = 'servico.aniversario_equipe';
    case Parabens = 'servico.parabens';
    case Piloto = 'servico.piloto';
    case ResumoSemanal = 'servico.resumo_semanal';
    case RelatorioMensal = 'servico.relatorio_mensal';
    case ClimaAberta = 'servico.clima_aberta';
    case ClimaLembrete = 'servico.clima_lembrete';
    case PessoaSaiuEscala = 'servico.pessoa_saiu_escala';

    public function categoria(): string
    {
        return match ($this) {
            self::ConvitePainel => 'convite',
            default => 'servico',
        };
    }

    /** Convites e avisos de serviço são obrigatórios: a pessoa não os desliga (RN-21). */
    public function obrigatorio(): bool
    {
        return in_array($this->categoria(), ['convite', 'servico'], true);
    }

    /**
     * Canais externos na ordem de preferência. Convite sai em todos que a pessoa tiver; serviço sai pelo
     * primeiro disponível (WhatsApp da organização, senão e-mail) e usa o seguinte só no reenvio.
     *
     * @return list<string>
     */
    public function canais(): array
    {
        // O aviso do limite não gasta a cota que ele mesmo anuncia: só e-mail (e a caixa).
        if ($this === self::LimiteWhatsappAlerta || $this === self::LimiteWhatsappAtingido) {
            return ['email'];
        }

        return match ($this->categoria()) {
            'convite' => ['email', 'whatsapp'],
            default => ['whatsapp', 'email'],
        };
    }

    /** Convite: e-mail e WhatsApp juntos, quando houver os dois contatos (OIK-ADR-0008 §12). */
    public function enviaEmTodosOsCanais(): bool
    {
        return $this->categoria() === 'convite';
    }

    /** Serviço: a pessoa troca o canal externo pela preferência, sem poder desligar o aviso. */
    public function permiteEscolherCanal(): bool
    {
        return $this->categoria() === 'servico';
    }

    /** Serviço: falha definitiva, ou WhatsApp sem entrega em 30 min, passa para o próximo canal. */
    public function reenviaPeloProximoCanal(): bool
    {
        return $this->categoria() === 'servico';
    }

    /** Categoria de template do WhatsApp (Meta). */
    public function categoriaTemplateWhatsapp(): string
    {
        return 'utility';
    }

    /** Serviço espera 8h–21h no fuso da organização; códigos e convites saem na hora (§14). */
    public function esperaJanelaDiurna(): bool
    {
        return $this->categoria() === 'servico';
    }

    /**
     * Para onde o aviso leva quando quem avisa não diz um destino mais específico. Os das escalas abrem
     * sempre a área do membro, que exige entrar: nunca há link público (OIK-ADR-0019 §5).
     */
    public function destinoPadrao(): ?string
    {
        return match ($this) {
            self::ConvitePainel, self::TransferenciaSolicitada, self::TransferenciaDecidida, self::ExportacaoPronta,
            self::LimiteWhatsappAlerta, self::LimiteWhatsappAtingido => null,
            self::EscalaPublicada, self::EscalaLembrete, self::EscalaCobranca, self::EscalaCancelada, self::VagaAberta,
            self::PesquisaDisponibilidade, self::TrocaProposta, self::TrocaAceita, self::TrocaExpirada => '/membro/escalas',
            self::EscalaRecusaLider, self::EscalaSemRespostaLider, self::TrocaAprovacao, self::PedidoServir, self::Piloto,
            self::CargoAtribuido, self::DelegacaoConcedida, self::ResumoSemanal, self::PessoaSaiuEscala => '/membro/lideranca',
            default => '/membro',
        };
    }

    /** @return list<string> */
    public static function queReenviam(): array
    {
        return array_values(array_map(
            static fn (self $tipo): string => $tipo->value,
            array_filter(self::cases(), static fn (self $tipo): bool => $tipo->reenviaPeloProximoCanal()),
        ));
    }
}
