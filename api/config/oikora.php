<?php

return [
    'versao' => env('OIKORA_VERSAO', 'dev'),

    // Dados das jornadas críticas, habilitados apenas no compose E2E.
    'seed_e2e' => filter_var(env('OIKORA_SEED_E2E', false), FILTER_VALIDATE_BOOL),

    // Segredos próprios dos campos sensíveis (OIK-ADR-0004 §8), nunca derivados da APP_KEY.
    'cifra' => [
        'campos' => [
            'chave_atual' => env('OIKORA_CHAVE_CAMPOS'),
            'chaves_anteriores' => array_values(array_filter(array_map(
                'trim',
                explode(',', (string) env('OIKORA_CHAVES_CAMPOS_ANTERIORES', '')),
            ))),
        ],
        'cpf' => [
            'chave_hmac' => env('OIKORA_CHAVE_HMAC_CPF'),
        ],
    ],

    // Chave do HMAC que resume identificador e IP em `eventos_autenticacao` e nos limites.
    'chave_resumo' => env('OIKORA_CHAVE_RESUMO', env('APP_KEY')),

    // OpenTelemetry (OIK-ADR-0010 §9): desligado por padrão; ligar com OTEL_SDK_DISABLED=false e o
    // endpoint OTLP/HTTP do coletor (Grafana Alloy).
    'otel' => [
        'ligado' => ! filter_var(env('OTEL_SDK_DISABLED', true), FILTER_VALIDATE_BOOL),
        'endpoint' => env('OTEL_EXPORTER_OTLP_ENDPOINT', 'http://alloy:4318'),
    ],

    // Filas conhecidas (plan.md §1), mostradas em GET /api/v1/saude mesmo quando vazias.
    'filas' => ['codigos', 'avisos', 'webhooks', 'default', 'pesadas'],

    // Valores provisórios: os números definitivos dependem da Spec de operação (U-22).
    'login' => [
        'janela_segundos' => (int) env('OIKORA_LOGIN_JANELA', 900),
        'tentativas_por_identificador' => (int) env('OIKORA_LOGIN_TENTATIVAS_IDENTIFICADOR', 5),
        'tentativas_por_ip' => (int) env('OIKORA_LOGIN_TENTATIVAS_IP', 30),
        'bloqueio_inicial_segundos' => (int) env('OIKORA_LOGIN_BLOQUEIO_INICIAL', 60),
        'bloqueio_maximo_segundos' => (int) env('OIKORA_LOGIN_BLOQUEIO_MAXIMO', 3600),
        'memoria_violacoes_segundos' => (int) env('OIKORA_LOGIN_MEMORIA_VIOLACOES', 86400),
    ],

    // Validade e SMS vêm dos ADRs 0003 §7 e 0008 §11; tentativas, reenvios e desafio são provisórios (U-22).
    'codigos' => [
        'validade_minutos' => (int) env('OIKORA_CODIGO_VALIDADE', 10),
        'tentativas' => (int) env('OIKORA_CODIGO_TENTATIVAS', 5),
        'reenvios' => (int) env('OIKORA_CODIGO_REENVIOS', 4),
        'desafio_minutos' => (int) env('OIKORA_DESAFIO_VALIDADE', 30),
        'sms_por_hora' => (int) env('OIKORA_SMS_POR_HORA', 3),
        'sms_por_dia' => (int) env('OIKORA_SMS_POR_DIA', 10),
        // `falso` (dev e testes) grava em storage; `real` chama Postmark, Meta e Twilio (T-11).
        'provedores' => env('OIKORA_CODIGOS_PROVEDORES', 'falso'),
    ],

    // Avisos (OIK-ADR-0008 §9, §10, T-18): `falso` em dev e testes; `real` usa Postmark e o número de
    // WhatsApp da organização.
    'avisos' => [
        'provedores' => env('OIKORA_AVISOS_PROVEDORES', 'falso'),
        // Tabela de preços do custo estimado em `uso_mensageria` (OIK-ADR-0008 §16), por canal e
        // categoria. Valores em aberto (U-04): zero até a Spec de planos; a fatura real do WhatsApp é da Meta.
        'precos' => [
            'whatsapp' => [
                'servico' => (float) env('OIKORA_PRECO_WHATSAPP_SERVICO', 0),
                'convite' => (float) env('OIKORA_PRECO_WHATSAPP_CONVITE', 0),
            ],
            'email' => [
                'servico' => (float) env('OIKORA_PRECO_EMAIL_SERVICO', 0),
                'convite' => (float) env('OIKORA_PRECO_EMAIL_CONVITE', 0),
            ],
        ],
    ],

    // Arquivos privados (OIK-ADR-0011 §7): logo, fotos e anexos só por URL assinada de curta duração.
    'arquivos' => [
        'disco' => env('OIKORA_ARQUIVOS_DISCO', 'arquivos'),
        'validade_minutos' => (int) env('OIKORA_ARQUIVOS_VALIDADE_MINUTOS', 5),
    ],

    // Elevação do painel (OIK-ADR-0003 §9): expira com 2h sem uso ou 12h no total.
    'painel' => [
        'elevacao_ociosa_minutos' => (int) env('OIKORA_ELEVACAO_OCIOSA_MINUTOS', 120),
        'elevacao_total_horas' => (int) env('OIKORA_ELEVACAO_TOTAL_HORAS', 12),
    ],

    // Regra das 24h do OIK-ADR-0003 §7.
    'dois_fatores' => [
        'canal_bloqueado_horas' => (int) env('OIKORA_2FA_CANAL_BLOQUEADO_HORAS', 24),
    ],

    // Validade do OIK-ADR-0003 §11; o limite de tentativas é provisório (U-22).
    'senha' => [
        'confirmacao_minutos' => (int) env('OIKORA_SENHA_CONFIRMACAO', 15),
        'tentativas_de_confirmacao' => (int) env('OIKORA_SENHA_TENTATIVAS_CONFIRMACAO', 5),
        'janela_segundos' => (int) env('OIKORA_SENHA_JANELA', 900),
    ],

    // Valores provisórios (U-22).
    'verificacao' => [
        'pedidos' => (int) env('OIKORA_VERIFICACAO_PEDIDOS', 5),
        'janela_segundos' => (int) env('OIKORA_VERIFICACAO_JANELA', 900),
    ],

    // Validade do OIK-ADR-0003 §8; os limites de pedidos são provisórios (U-22).
    'recuperacao' => [
        'validade_minutos' => (int) env('OIKORA_RECUPERACAO_VALIDADE', 60),
        'janela_segundos' => (int) env('OIKORA_RECUPERACAO_JANELA', 900),
        'pedidos_por_identificador' => (int) env('OIKORA_RECUPERACAO_PEDIDOS_IDENTIFICADOR', 5),
        'pedidos_por_ip' => (int) env('OIKORA_RECUPERACAO_PEDIDOS_IP', 30),
    ],

    // Auto-cadastro (OIK-ADR-0003 §4). O limite por IP é folgado: num culto, muita gente usa o mesmo Wi-Fi.
    'cadastro' => [
        'janela_segundos' => (int) env('OIKORA_CADASTRO_JANELA', 900),
        'pedidos_por_identificador' => (int) env('OIKORA_CADASTRO_PEDIDOS_IDENTIFICADOR', 5),
        'pedidos_por_ip' => (int) env('OIKORA_CADASTRO_PEDIDOS_IP', 30),
    ],
    'webhooks' => [
        'meta' => [
            'app_secret' => env('META_APP_SECRET'),
            'verify_token' => env('META_WEBHOOK_VERIFY_TOKEN'),
        ],
        'postmark' => [
            'usuario' => env('POSTMARK_WEBHOOK_USUARIO'),
            'senha' => env('POSTMARK_WEBHOOK_SENHA'),
        ],
        'twilio' => [
            'auth_token' => env('TWILIO_TOKEN'),
        ],
    ],
];
