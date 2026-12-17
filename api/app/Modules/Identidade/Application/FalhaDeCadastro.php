<?php

namespace App\Modules\Identidade\Application;

use RuntimeException;

final class FalhaDeCadastro extends RuntimeException
{
    private function __construct(public readonly string $motivo)
    {
        parent::__construct('identidade.cadastro.'.$motivo);
    }

    public static function muitasTentativas(): self
    {
        return new self('muitas_tentativas');
    }

    public static function contatoInvalido(): self
    {
        return new self('contato_invalido');
    }

    public static function recusada(): self
    {
        return new self('conta_nao_criada');
    }
}
