<?php

namespace App\Modules\Escalas\Application\Estrutura\Ministerios;

/** Nome único na igreja e pai de um nível só, ativo e da mesma igreja (RN-02). */
final readonly class ConferenciaDoMinisterio
{
    public function __construct(private Ministerios $ministerios) {}

    /**
     * @param  Ministerio|null  $atual  null ao criar
     * @return array<string, string> campo → código; vazio quando pode gravar
     */
    public function erros(int $igrejaId, DadosDoMinisterio $dados, ?Ministerio $pai, ?Ministerio $atual, bool $ativo): array
    {
        $erros = [];
        if ($this->ministerios->nomeEmUso($igrejaId, $dados->nome, $atual?->id)) {
            $erros['nome'] = 'nome_em_uso';
        }
        if ($dados->paiUuid === null) {
            return $erros;
        }

        $erroDoPai = match (true) {
            $pai === null, $pai->igrejaId !== $igrejaId, $pai->id === $atual?->id => 'pai_inexistente',
            $pai->paiId !== null => 'pai_e_subministerio',
            $atual !== null && $this->ministerios->subministerios($atual->id) !== [] => 'tem_subministerios',
            $ativo && ! $pai->ativo => 'pai_inativo',
            default => null,
        };

        return $erroDoPai === null ? $erros : [...$erros, 'pai' => $erroDoPai];
    }
}
