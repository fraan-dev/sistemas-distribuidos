<?php

namespace App\Http\Controllers;

use App\Http\Middleware\AutenticarSisAut;
use App\Models\Laboratorio;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class DisponibilidadeController extends Controller
{
    public function __invoke(Request $request, Laboratorio $laboratorio): JsonResponse
    {
        $dados = $request->validate([
            'data' => ['required', 'date_format:Y-m-d'],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fim' => ['required', 'date_format:H:i', 'after:hora_inicio'],
        ]);

        // Busca os horários reservados no banco.
        $reservas = $laboratorio->reservas()
            ->whereDate('data', $dados['data'])
            ->get(['hora_inicio', 'hora_fim'])
            ->toArray();

        try {
            // DISPONIBILIDADE-01 · Laravel envia os horários ao SistAut.
            $resposta = Http::sistaut('POST', "/laboratorios/{$laboratorio->id}/disponibilidade",
                [...$dados, 'reservas' => $reservas],
                $request->attributes->get(AutenticarSisAut::TOKEN_AUTENTICADO));
        } catch (ConnectionException) {
            return response()->json(['erro' => 'Serviço de disponibilidade indisponível.'], 503);
        }

        if ($resposta->unauthorized()) {
            return response()->json(['erro' => 'Informe um token Bearer válido.'], 401);
        }

        // DISPONIBILIDADE-03 · Laravel devolve o resultado ao cliente.
        $disponivel = $resposta->json('disponivel');
        if (! $resposta->ok() || ! is_bool($disponivel)) {
            return response()->json(['erro' => 'Resposta inválida do serviço de disponibilidade.'], 502);
        }

        file_put_contents('php://stderr', ($disponivel ? 'Horário disponível.' : 'Horário ocupado.').PHP_EOL);

        return response()->json([
            'laboratorio_id' => $laboratorio->id,
            ...$dados,
            'disponivel' => $disponivel,
        ]);
    }
}
