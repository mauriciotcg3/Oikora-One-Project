<?php

namespace App\Modules\Identidade\Application;

use App\Modules\Identidade\Domain\Identificador;
use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Auto-cadastro (OIK-ADR-0003 §4, §6): a conta nasce com um contato a verificar e sem acesso a organização
 * nenhuma. Contato que já é de outra conta é recusado sem dizer o porquê.
 */
final readonly class CriarConta
{
    public function __construct(
        private Convites $contas,
        private VerificarContato $verificar,
        private EventosAutenticacao $eventos,
        private RateLimiter $limitador,
        private Hasher $senhas,
    ) {}

    /**
     * @param  string  $contato  e-mail ou celular
     * @return array{id: int, contato: 'email'|'celular'}
     *
     * @throws FalhaDeCadastro
     */
    public function executar(string $contato, string $senha, string $ip): array
    {
        $normalizado = Identificador::normalizar($contato);
        $tipo = Identificador::tipo($normalizado) ?? throw FalhaDeCadastro::contatoInvalido();
        $contatoResumo = Resumo::de($normalizado);
        $ipResumo = Resumo::de($ip);

        if (! $this->dentroDoLimite($contatoResumo, $ipResumo)) {
            $this->eventos->registrar('auth.conta.limite', null, $contatoResumo, $ipResumo);

            throw FalhaDeCadastro::muitasTentativas();
        }

        // Antes de olhar o contato: o tempo de resposta não revela se a conta existe.
        $hash = $this->senhas->make($senha);
        $contaId = $this->criar($normalizado, $tipo, $hash);
        if ($contaId === null) {
            $this->eventos->registrar('auth.conta.recusada', null, $contatoResumo, $ipResumo);

            throw FalhaDeCadastro::recusada();
        }

        $this->eventos->registrar('auth.conta.criada', $contaId, $contatoResumo, $ipResumo);
        $this->verificar->pedir($contaId, $tipo);

        return ['id' => $contaId, 'contato' => $tipo];
    }

    private function criar(string $contato, string $tipo, string $hash): ?int
    {
        if ($this->contas->identificadorEmUso($contato)) {
            return null;
        }

        try {
            return $this->contas->criarConta($tipo === 'email' ? $contato : null, $tipo === 'celular' ? $contato : null, $hash);
        } catch (UniqueConstraintViolationException) {
            // Dois pedidos ao mesmo tempo com o mesmo contato: só o primeiro cria.
            return null;
        }
    }

    private function dentroDoLimite(string $contatoResumo, string $ipResumo): bool
    {
        $limites = [
            'cadastro:identificador:'.$contatoResumo => (int) config('oikora.cadastro.pedidos_por_identificador'),
            'cadastro:ip:'.$ipResumo => (int) config('oikora.cadastro.pedidos_por_ip'),
        ];
        foreach ($limites as $chave => $limite) {
            if ($this->limitador->tooManyAttempts($chave, $limite)) {
                return false;
            }
        }
        foreach (array_keys($limites) as $chave) {
            $this->limitador->hit($chave, (int) config('oikora.cadastro.janela_segundos'));
        }

        return true;
    }
}
