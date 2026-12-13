<?php

namespace App\Shared\Presentation;

final class ResumoOperacional
{
    /** @return array{chave: string, rotulo: string, valor: int, criterio: string, referencia_temporal: string, prioridade: string, destino: string} */
    public static function indicador(
        string $chave,
        string $rotulo,
        int $valor,
        string $criterio,
        string $prioridade,
        string $destino,
    ): array {
        return [
            'chave' => $chave,
            'rotulo' => $rotulo,
            'valor' => $valor,
            'criterio' => $criterio,
            'referencia_temporal' => now()->utc()->toAtomString(),
            'prioridade' => $prioridade,
            'destino' => $destino,
        ];
    }

    /**
     * @param  array{tipo: string, id: int|null}  $alcance
     * @param  list<array<string, mixed>>  $indicadores
     * @param  list<array{codigo: string, mensagem: string}>  $avisos
     * @return array{data: array{gerado_em: string, alcance: array{tipo: string, id: int|null}, indicadores: list<array<string, mixed>>, avisos_de_disponibilidade: list<array{codigo: string, mensagem: string}>}}
     */
    public static function envelope(array $alcance, array $indicadores, array $avisos = []): array
    {
        return [
            'data' => [
                'gerado_em' => now()->utc()->toAtomString(),
                'alcance' => $alcance,
                'indicadores' => $indicadores,
                'avisos_de_disponibilidade' => $avisos,
            ],
        ];
    }
}
