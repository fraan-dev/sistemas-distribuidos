<?php

use App\Http\Controllers\DisponibilidadeController;
use App\Http\Controllers\SisAutController;
use App\Http\Middleware\AutenticarSisAut;
use App\Models\Laboratorio;
use App\Models\Reserva;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;

// Exibe a página inicial pública.
Route::get('/', function () {
    return view('home');
})->name('home');

// Exibe o formulário público de login.
Route::view('/login', 'login')->name('login');

// Autentica o usuário e abre a sessão web.
Route::post('/login', [SisAutController::class, 'login'])->name('login.store');

// Encerra a sessão web e solicita a revogação do JWT.
Route::post('/logout', [SisAutController::class, 'logout'])->name('logout');

// Exibe a conta do usuário autenticado.
Route::get('/conta', function () {
    return response()->view('conta')->header('Cache-Control', 'no-store');
})->middleware('sisaut:web')->name('conta');

// Exibe o formulário de cadastro de contas.
Route::view('/cadastro', 'cadastro')->middleware('sisaut:web')->name('cadastro');

// Cadastra uma conta no SistAUT.
Route::post('/cadastro', [SisAutController::class, 'signup'])->middleware('sisaut:web')->name('cadastro.store');

// Exibe a documentação pública da API.
Route::view('/api-docs', 'api-docs')->name('api-docs');

// Entrega a especificação OpenAPI.
Route::get('/api/docs', function () {
    return response()->file(public_path('openapi.json'), ['Content-Type' => 'application/json']);
})->name('api.docs');
// Entrega os arquivos da interface da documentação.
Route::get('/api-docs/assets/{arquivo}', function (string $arquivo) {
    try {
        $url = rtrim(config('services.sistaut.url'), '/').'/api-docs/'.$arquivo;
        $resposta = Http::withoutRedirecting()->timeout(5)->get($url);
    } catch (ConnectionException) {
        abort(503);
    }

    abort_unless($resposta->ok(), 502);
    $tipo = $arquivo === 'swagger-ui.css' ? 'text/css' : 'text/javascript';

    return response($resposta->body(), 200, ['Content-Type' => $tipo]);
})->whereIn('arquivo', ['swagger-ui.css', 'swagger-ui-bundle.js'])->name('api-docs.ativos');

// Exibe o formulário protegido de consulta de disponibilidade.
Route::get('/consultar-disponibilidade', function () {
    return view('consultar-disponibilidade', ['laboratorios' => Laboratorio::all()]);
})->middleware('sisaut:web')->name('consultar-disponibilidade');
// Consulta os horários disponíveis de um laboratório.
Route::get('/consultar-disponibilidade/{laboratorio}', DisponibilidadeController::class)
    ->middleware('sisaut:web')
    ->name('disponibilidade.web');

// Exibe a lista pública de laboratórios.
Route::get('/laboratorios', function () {
    $laboratorios = Laboratorio::all();

    return view('laboratorios', compact('laboratorios'));
})->name('laboratorios');

// Lista as reservas do usuário autenticado.
Route::get('/reservas', function (Request $request) {
    $reservas = Reserva::with('laboratorio')
        ->doUsuario($request->attributes->get(AutenticarSisAut::USUARIO_AUTENTICADO))
        ->orderBy('data')
        ->orderBy('hora_inicio')
        ->get();

    return response()->view('reservas', compact('reservas'))->header('Cache-Control', 'no-store');
})->middleware('sisaut:web')->name('reservas');

// Exibe o formulário de nova reserva.
Route::get('/reservas/nova', function (Request $request) {
    $laboratorios = Laboratorio::all();

    $laboratorioSelecionado = $request->query('laboratorio');

    return view(
        'nova-reserva',
        compact('laboratorios', 'laboratorioSelecionado')
    );
})->middleware('sisaut:web')->name('reservas.nova');

// Cadastra uma reserva para o usuário autenticado.
Route::post('/reservas', function (Request $request) {
    $dados = $request->validate([
        'laboratorio_id' => ['required', 'exists:laboratorios,id'],
        'responsavel' => ['required', 'string', 'max:255'],
        'data' => ['required', 'date'],
        'hora_inicio' => ['required'],
        'hora_fim' => ['required', 'after:hora_inicio'],
        'finalidade' => ['nullable', 'string'],
    ]);

    $conflito = Reserva::where(
        'laboratorio_id',
        $dados['laboratorio_id']
    )
        ->where('data', $dados['data'])
        ->where(function ($query) use ($dados) {
            $query->where(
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
        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Esse laboratório já possui uma reserva nesse horário.',
            ], 422, ['X-Reserva-Disponibilidade' => 'conflito']);
        }

        return back()
            ->withInput()
            ->withErrors([
                'horario' =>
                    'Esse laboratório já possui uma reserva nesse horário.',
            ]);
    }

    $reserva = Reserva::create([
        ...$dados,
        'sisaut_usuario_id' => $request->attributes->get(AutenticarSisAut::USUARIO_AUTENTICADO),
    ]);

    if ($request->expectsJson()) {
        return response()->json([
            'id' => $reserva->id,
            'responsavel' => $reserva->responsavel,
        ], 201, ['X-Reserva-Disponibilidade' => 'livre']);
    }

    return redirect()
        ->route('reservas')
        ->with(
            'sucesso',
            'Reserva cadastrada com sucesso.'
        );
})->middleware('sisaut:web')->name('reservas.store');

// Exibe o formulário de edição de uma reserva própria.
Route::get(
    '/reservas/{reserva}/editar',
    function (Request $request, Reserva $reserva) {
        abort_unless($reserva->pertenceAoUsuario($request->attributes->get(AutenticarSisAut::USUARIO_AUTENTICADO)), 404);
        $laboratorios = Laboratorio::all();

        return view(
            'editar-reserva',
            compact('reserva', 'laboratorios')
        );
    }
)->middleware('sisaut:web')->name('reservas.editar');

// Atualiza uma reserva do usuário autenticado.
Route::put(
    '/reservas/{reserva}',
    function (Request $request, Reserva $reserva) {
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
            ->where('id', '!=', $reserva->id)
            ->where(function ($query) use ($dados) {
                $query->where(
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
            return back()
                ->withInput()
                ->withErrors([
                    'horario' =>
                        'Esse laboratório já possui uma reserva nesse horário.',
                ]);
        }

        $reserva->update($dados);

        return redirect()
            ->route('reservas')
            ->with(
                'sucesso',
                'Reserva atualizada com sucesso!'
            );
    }
)->middleware('sisaut:web')->name('reservas.atualizar');

// Exclui uma reserva do usuário autenticado.
Route::delete(
    '/reservas/{reserva}',
    function (Request $request, Reserva $reserva) {
        abort_unless($reserva->pertenceAoUsuario($request->attributes->get(AutenticarSisAut::USUARIO_AUTENTICADO)), 404);
        $reserva->delete();

        return redirect()
            ->route('reservas')
            ->with(
                'sucesso',
                'Reserva excluída com sucesso!'
            );
    }
)->middleware('sisaut:web')->name('reservas.excluir');
