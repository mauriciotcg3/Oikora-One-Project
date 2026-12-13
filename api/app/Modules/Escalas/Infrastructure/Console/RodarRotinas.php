<?php

namespace App\Modules\Escalas\Infrastructure\Console;

use App\Modules\Organizacao\Contracts\ConsultaOrganizacoes;
use App\Shared\Rotinas\RodarRotinaDaOrganizacao;
use App\Shared\Rotinas\Rotina;
use Illuminate\Console\Command;

/** Distribui cada rotina do módulo por organização, no fuso dela (OIK-ADR-0018 §5; RN-23). */
final class RodarRotinas extends Command
{
    protected $signature = 'escalas:rotinas';

    protected $description = 'Distribui as rotinas das Escalas por organização';

    public function handle(ConsultaOrganizacoes $organizacoes): int
    {
        /** @var list<class-string<Rotina>> $rotinas */
        $rotinas = $this->laravel->make('escalas.rotinas');
        if ($rotinas === []) {
            return self::SUCCESS;
        }

        $ids = $organizacoes->idsDisponiveis();
        foreach ($ids as $organizacaoId) {
            $fuso = $organizacoes->perfilDeEnvio($organizacaoId)->fuso;
            foreach ($rotinas as $rotina) {
                RodarRotinaDaOrganizacao::dispatch('escalas', $rotina, $organizacaoId, $fuso);
            }
        }
        $this->info(count($rotinas).' rotina(s) em '.count($ids).' organização(ões).');

        return self::SUCCESS;
    }
}
