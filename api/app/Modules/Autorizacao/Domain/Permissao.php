<?php

namespace App\Modules\Autorizacao\Domain;

enum Permissao: string
{
    case OrganizacaoConfigurar = 'organizacao.configurar';
    case IgrejasGerir = 'igrejas.gerir';
    case AcessosGerir = 'acessos.gerir';
    case PapeisGerir = 'papeis.gerir';
    case AuditoriaVer = 'auditoria.ver';
    case AvisosWhatsappGerir = 'avisos.whatsapp.gerir';
    case PessoasConfigurar = 'pessoas.configurar';
    case SolicitacoesPermissaoAprovar = 'permissoes.solicitacoes.aprovar';
    case PessoasVer = 'pessoas.ver';
    case PessoasCriar = 'pessoas.criar';
    case PessoasEditar = 'pessoas.editar';
    case PessoasExcluir = 'pessoas.excluir';
    case PessoasExportar = 'pessoas.exportar';
    case PessoasMesclar = 'pessoas.mesclar';
    case TransferenciasSolicitar = 'pessoas.transferencias.solicitar';
    case TransferenciasAprovar = 'pessoas.transferencias.aprovar';
    case SaudeVer = 'pessoas.sensiveis.saude.ver';
    case SaudeEditar = 'pessoas.sensiveis.saude.editar';
    case DocumentosVer = 'pessoas.sensiveis.documentos.ver';
    case DocumentosEditar = 'pessoas.sensiveis.documentos.editar';
    case ContatosVer = 'pessoas.sensiveis.contatos.ver';
    case ContatosEditar = 'pessoas.sensiveis.contatos.editar';
    case FeVer = 'pessoas.sensiveis.fe.ver';
    case FeEditar = 'pessoas.sensiveis.fe.editar';
    // Escalas e programação, para a secretaria (OIK-ADR-0017 §4). Valem no escopo da igreja, menos
    // `programacao.bloqueios.todas`, que só vale no escopo da organização.
    case VinculosDecidir = 'vinculos.decidir';
    case MinisteriosGerir = 'ministerios.gerir';
    case MinisteriosMembrosGerir = 'ministerios.membros.gerir';
    case ProgramacaoGerir = 'programacao.gerir';
    case ProgramacaoBloqueiosTodas = 'programacao.bloqueios.todas';
    case EscalasGerir = 'escalas.gerir';
    case EscalasRelatoriosVer = 'escalas.relatorios.ver';
    case EscalasClimaVer = 'escalas.clima.ver';

    /**
     * Pode ser pedida por concessão temporária (OIK-ADR-0012 §6): governança e exportação, não. A
     * própria aprovação de solicitações também não, para ninguém decidir pedidos por concessão. Das
     * escalas, só a consulta aos relatórios (OIK-SPEC-0006 T-02).
     */
    public function solicitavel(): bool
    {
        return ! in_array($this, [
            self::PapeisGerir,
            self::AcessosGerir,
            self::PessoasExportar,
            self::SolicitacoesPermissaoAprovar,
            self::VinculosDecidir,
            self::MinisteriosGerir,
            self::MinisteriosMembrosGerir,
            self::ProgramacaoGerir,
            self::ProgramacaoBloqueiosTodas,
            self::EscalasGerir,
            self::EscalasClimaVer,
        ], true);
    }

    /** Rótulo estável para clientes que exibem o catálogo de permissões. */
    public function rotulo(): string
    {
        return match ($this) {
            self::OrganizacaoConfigurar => 'Configurar organização',
            self::IgrejasGerir => 'Gerir igrejas',
            self::AcessosGerir => 'Gerir acessos',
            self::PapeisGerir => 'Gerir papéis',
            self::AuditoriaVer => 'Ver auditoria',
            self::AvisosWhatsappGerir => 'Gerir avisos por WhatsApp',
            self::PessoasConfigurar => 'Configurar pessoas',
            self::SolicitacoesPermissaoAprovar => 'Aprovar solicitações temporárias',
            self::PessoasVer => 'Ver pessoas',
            self::PessoasCriar => 'Cadastrar pessoas',
            self::PessoasEditar => 'Editar pessoas',
            self::PessoasExcluir => 'Excluir pessoas',
            self::PessoasExportar => 'Exportar pessoas',
            self::PessoasMesclar => 'Mesclar pessoas',
            self::TransferenciasSolicitar => 'Solicitar transferências',
            self::TransferenciasAprovar => 'Aprovar transferências',
            self::SaudeVer => 'Ver dados de saúde',
            self::SaudeEditar => 'Editar dados de saúde',
            self::DocumentosVer => 'Ver documentos',
            self::DocumentosEditar => 'Editar documentos',
            self::ContatosVer => 'Ver contatos',
            self::ContatosEditar => 'Editar contatos',
            self::FeVer => 'Ver dados de fé',
            self::FeEditar => 'Editar dados de fé',
            self::VinculosDecidir => 'Decidir pedidos de vínculo',
            self::MinisteriosGerir => 'Gerir ministérios e cargos',
            self::MinisteriosMembrosGerir => 'Gerir membros dos ministérios',
            self::ProgramacaoGerir => 'Gerir cultos e programação',
            self::ProgramacaoBloqueiosTodas => 'Bloquear datas em todas as igrejas',
            self::EscalasGerir => 'Montar escalas',
            self::EscalasRelatoriosVer => 'Ver relatórios de escalas',
            self::EscalasClimaVer => 'Ver pesquisa de clima',
        };
    }

    public function grupo(): string
    {
        return match (true) {
            str_starts_with($this->value, 'pessoas.sensiveis.') => 'Dados sensíveis',
            str_starts_with($this->value, 'pessoas.') => 'Pessoas',
            preg_match('/^(vinculos|ministerios|programacao|escalas)\./', $this->value) === 1 => 'Escalas',
            default => 'Administração',
        };
    }

    /** Categoria sensível (`saude`, `documentos`, `contatos`, `fe`), ou null (OIK-ADR-0012 §5). */
    public function categoriaSensivel(): ?string
    {
        return preg_match('/^pessoas\.sensiveis\.([a-z]+)\./', $this->value, $partes) === 1 ? $partes[1] : null;
    }
}
