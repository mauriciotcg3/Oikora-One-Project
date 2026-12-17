<?php

namespace App\Modules\Identidade\Infrastructure;

use App\Modules\Identidade\Contracts\ContatosDaConta;
use Illuminate\Support\Facades\DB;

/**
 * Sob a RLS de `contas`: na organização em contexto, só enxerga conta com acesso ativo nela. Quem pediu
 * vínculo e foi recusado não tem acesso: o contato dele vem da via estreita do pedido, para o aviso sair.
 */
final class ContatosDaContaPostgres implements ContatosDaConta
{
    public function endereco(int $contaId, string $canal): ?string
    {
        $coluna = $canal === 'whatsapp' ? 'celular' : 'email';
        $valor = DB::table('contas')->where('id', $contaId)->value($coluna)
            ?? DB::scalar("select {$coluna} from identidade_contatos_de_quem_pediu(?)", ['{'.$contaId.'}']);

        return is_string($valor) && $valor !== '' ? $valor : null;
    }
}
