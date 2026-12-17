<?php

namespace App\Modules\Escalas\Presentation\Estrutura;

use App\Modules\Escalas\Application\Resultado;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

trait RespondeRecusa
{
    private function recusa(Resultado $resultado): JsonResponse
    {
        if ($resultado->erros !== []) {
            throw ValidationException::withMessages($resultado->erros);
        }

        return new JsonResponse(['codigo' => $resultado->codigo], $resultado->status);
    }
}
