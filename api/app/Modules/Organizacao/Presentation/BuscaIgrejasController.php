<?php

namespace App\Modules\Organizacao\Presentation;

use App\Modules\Organizacao\Contracts\IgrejasPublicas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class BuscaIgrejasController
{
    /**
     * Busca pública de igrejas, para pedir vínculo. Só identificador público, nome e cidade.
     */
    public function __invoke(Request $request, IgrejasPublicas $igrejas): JsonResponse
    {
        $dados = $request->validate(['q' => ['required', 'string', 'min:3', 'max:120']]);

        return new JsonResponse(['data' => $igrejas->buscar(trim($dados['q']))]);
    }
}
