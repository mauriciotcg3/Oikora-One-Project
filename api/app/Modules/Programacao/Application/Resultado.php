<?php

namespace App\Modules\Programacao\Application;

/** Saída das Actions da Programação. Negação não lança exceção, como nos outros módulos. */
final readonly class Resultado
{
    /** @param  array<string, string>  $erros  campo → código, para o 422 por campo */
    private function __construct(
        public int $status,
        public ?string $codigo,
        public mixed $dados,
        public array $erros = [],
    ) {}

    public static function ok(mixed $dados = null, int $status = 200): self
    {
        return new self($status, null, $dados);
    }

    public static function falha(int $status, string $codigo, mixed $dados = null): self
    {
        return new self($status, $codigo, $dados);
    }

    public static function negado(): self
    {
        return new self(403, 'authz.denied', null);
    }

    /** @param  array<string, string>  $erros */
    public static function invalido(array $erros): self
    {
        return new self(422, 'campos_invalidos', null, $erros);
    }

    public function sucesso(): bool
    {
        return $this->codigo === null;
    }
}
