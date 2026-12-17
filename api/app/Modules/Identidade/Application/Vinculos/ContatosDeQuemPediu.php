<?php

namespace App\Modules\Identidade\Application\Vinculos;

/** Contatos da conta que pediu. Só o verificado prova que o contato é dela. */
final readonly class ContatosDeQuemPediu
{
    public function __construct(
        public ?string $email,
        public ?string $celular,
        public bool $emailVerificado,
        public bool $celularVerificado,
    ) {}

    public function emailConfiavel(): ?string
    {
        return $this->emailVerificado ? $this->email : null;
    }

    public function celularConfiavel(): ?string
    {
        return $this->celularVerificado ? $this->celular : null;
    }
}
