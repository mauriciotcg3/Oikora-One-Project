<?php

namespace App\Modules\Identidade\Presentation;

use App\Modules\Identidade\Application\CriarConta;
use App\Modules\Identidade\Application\FalhaDeCadastro;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

final class CadastroController
{
    /**
     * Cria a conta sem convite, com e-mail ou celular, já deixa a sessão aberta e manda o código para verificar
     * o contato. A conta não tem acesso a organização nenhuma: o próximo passo é o pedido de vínculo.
     */
    public function __invoke(Request $request, CriarConta $criar): JsonResponse
    {
        if (Auth::guard('web')->check()) {
            return new JsonResponse(['codigo' => 'ja_autenticado'], 409);
        }

        $dados = $request->validate([
            'contato' => ['required', 'string', 'max:255'],
            'senha' => ['required', 'string', 'max:1024', 'confirmed', Password::defaults()],
        ]);

        try {
            $conta = $criar->executar($dados['contato'], $dados['senha'], (string) $request->ip());
        } catch (FalhaDeCadastro $falha) {
            return $falha->motivo === 'muitas_tentativas'
                ? new JsonResponse(['codigo' => 'muitas_tentativas', 'message' => 'Muitas tentativas. Aguarde para tentar de novo.'], 429)
                : throw ValidationException::withMessages(['contato' => $falha->motivo]);
        }

        Auth::guard('web')->loginUsingId($conta['id']);
        $request->session()->regenerate();

        return new JsonResponse(['data' => ['contato' => $conta['contato']]], 201);
    }
}
