<?php

use App\Http\Controllers\DisponibilidadeController;
use App\Http\Controllers\SisAutController;
use App\Http\Middleware\AutenticarSisAut;
use App\Models\Laboratorio;
use App\Models\Reserva;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Rotas públicas

// Autentica o usuário e retorna o JWT.
Route::post('/usuarios/signin', [SisAutController::class, 'signin']);

// Lista os laboratórios cadastrados.
Route::get('/laboratorios', function () {
    return response()->json(Laboratorio::all());
});

// Rotas protegidas por Bearer Token

// Revoga no SistAUT o JWT enviado no cabeçalho.
Route::post('/usuarios/logout', [SisAutController::class, 'logoutApi']);

// Consulta a disponibilidade de um laboratório.
Route::get('/laboratorios/{laboratorio}/disponibilidade', DisponibilidadeController::class)
    ->middleware('sisaut')
    ->name('api.disponibilidade');

Route::middleware('sisaut')->group(function () {
    // Lista as reservas do usuário autenticado.
    Route::get('/reservas', function (Request $request) {
        $reservas = Reserva::with('laboratorio')
            ->doUsuario($request->attributes->get(AutenticarSisAut::USUARIO_AUTENTICADO))
            ->orderBy('data')
            ->orderBy('hora_inicio')
            ->get();

        return response()->json($reservas)->header('Cache-Control', 'no-store');
    });

    // Cadastra uma reserva para o usuário autenticado.
    Route::post('/reservas', function (Request $request) {

        $dados = $request->validate([
            'laboratorio_id' => [
                'required',
                'exists:laboratorios,id',
            ],

            'responsavel' => [
                'required',
                'string',
                'max:255',
            ],

            'data' => [
                'required',
                'date',
            ],

            'hora_inicio' => [
                'required',
            ],

            'hora_fim' => [
                'required',
                'after:hora_inicio',
            ],

            'finalidade' => [
                'nullable',
                'string',
            ],
        ]);

        // Confere conflitos antes de gravar a reserva.
        $conflito = Reserva::where(
            'laboratorio_id',
            $dados['laboratorio_id']
        )
            ->where('data', $dados['data'])
            ->where(function ($query) use ($dados) {
                $query
                    ->where(
                        'hora_inicio',
                        '<',
                        $dados['hora_fim']
                    )
                    ->where(
                        'hora_fim',
                        '>',
                        $dados['hora_inicio']
                    );
            })
            ->exists();

        if ($conflito) {
            return response()->json([
                'erro' =>
                    'Esse laboratório já possui uma reserva nesse horário.',
            ], 422);
        }

        $reserva = Reserva::create([
            ...$dados,
            'sisaut_usuario_id' => $request->attributes->get(AutenticarSisAut::USUARIO_AUTENTICADO),
        ]);

        return response()->json([
            'mensagem' =>
                'Reserva criada com sucesso.',

            'reserva' =>
                $reserva->load('laboratorio'),
        ], 201);
    })->name('api.reservas.store');

    // Atualiza uma reserva do usuário autenticado.
    Route::put('/reservas/{reserva}', function (
        Request $request,
        Reserva $reserva
    ) {
        abort_unless($reserva->pertenceAoUsuario($request->attributes->get(AutenticarSisAut::USUARIO_AUTENTICADO)), 404);

        $dados = $request->validate([
            'laboratorio_id' => [
                'required',
                'exists:laboratorios,id',
            ],

            'responsavel' => [
                'required',
                'string',
                'max:255',
            ],

            'data' => [
                'required',
                'date',
            ],

            'hora_inicio' => [
                'required',
            ],

            'hora_fim' => [
                'required',
                'after:hora_inicio',
            ],

            'finalidade' => [
                'nullable',
                'string',
            ],
        ]);

        $conflito = Reserva::where(
            'laboratorio_id',
            $dados['laboratorio_id']
        )
            ->where('data', $dados['data'])
            ->where(
                'id',
                '!=',
                $reserva->id
            )
            ->where(function ($query) use ($dados) {
                $query
                    ->where(
                        'hora_inicio',
                        '<',
                        $dados['hora_fim']
                    )
                    ->where(
                        'hora_fim',
                        '>',
                        $dados['hora_inicio']
                    );
            })
            ->exists();

        if ($conflito) {
            return response()->json([
                'erro' =>
                    'Esse laboratório já possui uma reserva nesse horário.',
            ], 422);
        }

        $reserva->update($dados);

        return response()->json([
            'mensagem' =>
                'Reserva atualizada com sucesso.',

            'reserva' =>
                $reserva->load('laboratorio'),
        ]);
    });

    // Exclui uma reserva do usuário autenticado.
    Route::delete('/reservas/{reserva}', function (
        Request $request,
        Reserva $reserva
    ) {

        abort_unless($reserva->pertenceAoUsuario($request->attributes->get(AutenticarSisAut::USUARIO_AUTENTICADO)), 404);
        $reserva->delete();

        return response()->json([
            'mensagem' =>
                'Reserva excluída com sucesso.',
        ]);
    });
});
