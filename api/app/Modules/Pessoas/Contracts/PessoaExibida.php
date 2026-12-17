<?php

namespace App\Modules\Pessoas\Contracts;

final readonly class PessoaExibida
{
    /**
     * @param  string|null  $fotoUrl  URL assinada, de curta duração
     * @param  string|null  $aniversario  `MM-DD`, nunca o ano
     * @param  bool  $menorDeIdade  false também quando a ficha não tem nascimento
     * @param  bool  $responsavelAutorizou  autorização do responsável para mostrar dados do menor à equipe
     */
    public function __construct(
        public int $id,
        public string $uuid,
        public string $nome,
        public ?string $fotoUrl,
        public ?string $aniversario,
        public bool $menorDeIdade,
        public bool $responsavelAutorizou,
    ) {}

    /** Menor só aparece com a autorização do responsável (RN-20). */
    public function aniversarioParaEquipe(): ?string
    {
        return $this->menorDeIdade && ! $this->responsavelAutorizou ? null : $this->aniversario;
    }
}
