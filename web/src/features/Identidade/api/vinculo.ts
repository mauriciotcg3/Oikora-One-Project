import { ErroHttp, requisitar } from '../../../shared/http'

// Pedido de vínculo à igreja (OIK-ADR-0003 §6; OIK-SPEC-0006 T-05):
// - GET /igrejas/busca?q= → { data: [{ id, nome, cidade }] }, no mínimo 3 letras.
// - GET /conta/pedidos-vinculo → { data: pedidos }, do mais novo para o mais antigo.
// - POST /conta/pedidos-vinculo { igreja, nome, nascimento, mensagem? } → 201; 409 `pedido_pendente` ou
//   `ja_vinculado`; 422 por campo.

export interface IgrejaPublica {
  id: string
  nome: string
  cidade: string | null
}

export interface PedidoDeVinculo {
  id: string
  igreja: { id: string; nome: string }
  estado: string
  motivo: string | null
}

export interface NovoPedido {
  igreja: string
  nome: string
  nascimento: string
  mensagem?: string
}

/** `decidido`: já há pedido pendente ou vínculo, feito em outra aba; basta reler a situação. */
export type ResultadoPedido = 'enviado' | 'decidido' | 'igreja' | 'nome' | 'nascimento' | 'falha'

export async function buscarIgrejas(termo: string): Promise<IgrejaPublica[]> {
  return (await requisitar<{ data: IgrejaPublica[] }>('GET', `/igrejas/busca?q=${encodeURIComponent(termo)}`)).data
}

export async function lerPedidos(): Promise<PedidoDeVinculo[]> {
  return (await requisitar<{ data: PedidoDeVinculo[] }>('GET', '/conta/pedidos-vinculo')).data
}

export async function pedirVinculo(pedido: NovoPedido): Promise<ResultadoPedido> {
  try {
    await requisitar<unknown>('POST', '/conta/pedidos-vinculo', pedido)
    return 'enviado'
  } catch (erro) {
    if (!(erro instanceof ErroHttp)) return 'falha'
    if (erro.codigo === 'pedido_pendente' || erro.codigo === 'ja_vinculado') return 'decidido'
    const campos = erro.corpo.errors ?? {}
    return (['igreja', 'nome', 'nascimento'] as const).find((campo) => campo in campos) ?? 'falha'
  }
}
