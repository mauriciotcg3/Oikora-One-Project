import { readFileSync } from 'node:fs'

// Orçamento do JavaScript que cada entrada baixa antes de abrir. O build divide o código comum em pedaços
// (`FronteiraDaEntrada-*.js`, `TextField-*.js`…), então medir só `membro-*.js` esconderia quase tudo: a lista
// vem do HTML gerado, que traz a entrada e os `modulepreload` de tudo que ela importa.
const iniciais = (entrada) =>
  [...readFileSync(`dist/${entrada}.html`, 'utf8').matchAll(/"\/(assets\/[^"]+\.js)"/g)].map(([, arquivo]) => `dist/${arquivo}`)

export default [
  { name: 'painel', path: iniciais('painel'), limit: '350 KB', gzip: true },
  { name: 'membro', path: iniciais('membro'), limit: '200 KB', gzip: true },
]
