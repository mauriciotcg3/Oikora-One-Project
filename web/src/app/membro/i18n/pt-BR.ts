// Namespace `membro`: textos da raiz da entrada (OIK-ADR-0006 §13).
export const membroPtBR = {
  shell: {
    titulo: 'Oikora One',
    navegacao: 'Navegação principal',
    pularParaConteudo: 'Pular para o conteúdo',
    sair: 'Sair',
    sairFalhou: 'Não foi possível sair agora. Tente de novo.',
    carregando: 'Abrindo sua área…',
    erroTitulo: 'Não foi possível abrir sua área',
    erroTexto: 'Confira sua conexão e tente de novo.',
    tentarDeNovo: 'Tentar de novo',
    inicio: 'Início',
  },
  inicio: {
    titulo: 'Que bom ter você aqui',
    texto: 'Sua conta está ligada a {{organizacao}}. O que você precisar da igreja aparece no menu.',
  },
  escolha: {
    titulo: 'Qual igreja você quer abrir?',
    texto: 'Sua conta está ligada a mais de uma. Você pode trocar quando quiser.',
    trocar: 'Trocar de igreja',
    falhou: 'Não foi possível abrir essa igreja. Tente de novo.',
  },
  naoEncontrada: {
    titulo: 'Página não encontrada',
    texto: 'O endereço pode ter mudado ou esta parte ainda não está disponível.',
  },
  erro: {
    titulo: 'Algo deu errado',
    texto: 'A tela não pôde ser mostrada. Recarregue a página; se continuar, fale com a secretaria da sua igreja.',
    codigo: 'Código para o suporte: {{traceId}}',
    recarregar: 'Recarregar',
  },
} as const
