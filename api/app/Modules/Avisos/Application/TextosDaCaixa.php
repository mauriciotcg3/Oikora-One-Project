<?php

namespace App\Modules\Avisos\Application;

use App\Modules\Avisos\Domain\TipoAviso;

/**
 * Texto de cada tipo, montado na leitura (OIK-ADR-0008 §7): o banco guarda só tipo, referência e
 * destino. Entra apenas o nome da organização; nada da ficha, então o texto não depende do alcance de
 * quem lê e não vaza dado de uma Pessoa fora dele. O e-mail usa os mesmos textos.
 */
final class TextosDaCaixa
{
    /** @return array{titulo: string, texto: string, acao: string} */
    public static function do(TipoAviso $tipo, string $organizacao): array
    {
        [$titulo, $texto, $acao] = match ($tipo) {
            TipoAviso::ConvitePainel => ['Convite para o painel', "Você foi convidado(a) para acessar o painel de {$organizacao} no Oikora.", 'Aceitar convite'],
            TipoAviso::TransferenciaSolicitada => ['Pedido de transferência', "Há um pedido de transferência aguardando sua análise em {$organizacao}.", 'Ver pedido'],
            TipoAviso::TransferenciaDecidida => ['Transferência decidida', "Um pedido de transferência de {$organizacao} foi decidido.", 'Ver transferência'],
            TipoAviso::ExportacaoPronta => ['Exportação pronta', "A exportação que você pediu em {$organizacao} está pronta para baixar.", 'Baixar arquivo'],
            TipoAviso::LimiteWhatsappAlerta => ['Limite de WhatsApp perto do fim', "{$organizacao} já usou 80% do limite mensal de mensagens de WhatsApp.", 'Ver configuração'],
            TipoAviso::LimiteWhatsappAtingido => ['Limite de WhatsApp atingido', "{$organizacao} atingiu o limite mensal de WhatsApp. Até o próximo mês, os avisos de serviço seguem por e-mail e pela caixa de avisos; convites continuam.", 'Ver configuração'],
            TipoAviso::VinculoDecidido => ['Pedido de vínculo respondido', "Seu pedido de vínculo com {$organizacao} foi respondido pela secretaria.", 'Ver resposta'],
            TipoAviso::EscalaPublicada => ['Você está na escala', "Você foi escalado(a) para servir em {$organizacao}. Confirme se pode.", 'Ver escala'],
            TipoAviso::EscalaLembrete => ['Lembrete da sua escala', "Você serve amanhã em {$organizacao}. Confira o horário e a função.", 'Ver escala'],
            TipoAviso::EscalaCobranca => ['Confirme sua escala', "Você ainda não respondeu a uma escala de {$organizacao}. Diga se pode servir.", 'Responder'],
            TipoAviso::EscalaRecusaLider => ['Alguém não pode servir', "Uma pessoa da sua equipe em {$organizacao} avisou que não pode servir. Escolha quem entra no lugar.", 'Ver escala'],
            TipoAviso::EscalaSemRespostaLider => ['Escala sem resposta', "Há pessoas que ainda não responderam à escala de amanhã em {$organizacao}.", 'Ver escala'],
            TipoAviso::EscalaCancelada => ['Escala cancelada', "Uma escala em que você ia servir em {$organizacao} foi cancelada.", 'Ver escalas'],
            TipoAviso::VagaAberta => ['Há uma vaga na escala', "Uma vaga na escala de {$organizacao} está aberta para você.", 'Ver vaga'],
            TipoAviso::PesquisaDisponibilidade => ['Quando você pode servir?', "{$organizacao} quer saber sua disponibilidade para as próximas escalas.", 'Responder'],
            TipoAviso::TrocaProposta => ['Pedido de troca', "Alguém da sua equipe em {$organizacao} pediu para trocar de dia com você.", 'Ver pedido'],
            TipoAviso::TrocaAceita => ['Troca confirmada', "Uma troca de dia na escala de {$organizacao} foi confirmada.", 'Ver escala'],
            TipoAviso::TrocaExpirada => ['Troca sem resposta', "Seu pedido de troca em {$organizacao} venceu sem resposta. Você continua na escala.", 'Ver escala'],
            TipoAviso::TrocaAprovacao => ['Troca esperando aprovação', "Uma troca de dia na sua equipe em {$organizacao} espera sua aprovação.", 'Ver troca'],
            TipoAviso::CargoAtribuido => ['Você tem um novo cargo', "Você recebeu um cargo em um ministério de {$organizacao}.", 'Ver ministério'],
            TipoAviso::CargoRetirado => ['Seu cargo mudou', "Você deixou de ocupar um cargo em um ministério de {$organizacao}. Você continua na equipe.", 'Ver detalhes'],
            TipoAviso::DelegacaoConcedida => ['Você pode montar escalas', "Agora você também pode montar a escala de um ministério de {$organizacao}.", 'Montar escala'],
            TipoAviso::DelegacaoRetirada => ['Você não monta mais a escala', "A permissão para montar a escala de um ministério de {$organizacao} foi retirada.", 'Ver detalhes'],
            TipoAviso::PedidoServir => ['Alguém quer servir', "Uma pessoa pediu para servir no seu ministério em {$organizacao}.", 'Ver pedido'],
            TipoAviso::PedidoServirDecidido => ['Seu pedido para servir foi respondido', "Seu pedido para servir em um ministério de {$organizacao} foi respondido.", 'Ver resposta'],
            TipoAviso::AvisoMinisterio => ['Recado do ministério', "Há um recado novo do seu ministério em {$organizacao}.", 'Ler recado'],
            TipoAviso::Agradecimento => ['Obrigado por servir', "A liderança de {$organizacao} deixou um agradecimento para você.", 'Ver agradecimento'],
            TipoAviso::AniversarioEquipe => ['Aniversário na equipe', "Alguém da sua equipe em {$organizacao} faz aniversário hoje.", 'Dar parabéns'],
            TipoAviso::Parabens => ['Você recebeu parabéns', "Alguém da sua equipe em {$organizacao} mandou parabéns para você.", 'Ver mensagem'],
            TipoAviso::Piloto => ['Piloto da escala', "O piloto automático deu mais um passo na escala do seu ministério em {$organizacao}. Nada é publicado sem você.", 'Ver escala'],
            TipoAviso::ResumoSemanal => ['Resumo da semana', "O resumo da semana do seu ministério em {$organizacao} está pronto.", 'Ver resumo'],
            TipoAviso::RelatorioMensal => ['Relatório do mês', "O relatório mensal das escalas de {$organizacao} está pronto.", 'Ver relatório'],
            TipoAviso::ClimaAberta => ['Pesquisa de clima', "Conte como tem sido servir em {$organizacao}. A resposta é anônima.", 'Responder'],
            TipoAviso::ClimaLembrete => ['A pesquisa de clima está acabando', "Ainda dá tempo de responder à pesquisa anônima de {$organizacao}.", 'Responder'],
            TipoAviso::PessoaSaiuEscala => ['Vaga aberta na sua equipe', "Uma pessoa saiu da igreja e deixou vaga em escalas do seu ministério em {$organizacao}.", 'Ver pendências'],
        };

        return ['titulo' => $titulo, 'texto' => $texto, 'acao' => $acao];
    }
}
