<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class AutenticarSisAut
{
    public const TOKEN_SESSAO = 'sisaut_token';
    public const NOME_SESSAO = 'sisaut_nome';
    public const DESTINO_SESSAO = 'sisaut_destino';
    public const TOKEN_AUTENTICADO = 'sisaut_token_autenticado';
    public const USUARIO_AUTENTICADO = 'sisaut_usuario_autenticado';
    public const BLOQUEIO_RESERVAS = 'sisaut-reservas-e-exclusao-de-contas';

    public function handle(Request $request, Closure $next, string $canal = 'api'): Response
    {
        if ($request->routeIs('disponibilidade.web')) {
            $request->headers->set('Accept', 'application/json');
        }

        if ($request->routeIs('reservas.store', 'api.reservas.store')) {
            try {
                $resposta = Cache::store('file')->lock(self::BLOQUEIO_RESERVAS, 120)
                    ->block(5, fn () => $this->autenticar($request, $next, $canal));

                return $resposta;
            } catch (LockTimeoutException) {
                return $this->falha($request, $canal, 'Há uma atualização em curso. Tente novamente.', 503);
            }
        }

        return $this->autenticar($request, $next, $canal);
    }

    private function autenticar(Request $request, Closure $next, string $canal): Response
    {
        $token = $canal === 'web'
            ? $request->session()->get(self::TOKEN_SESSAO)
            : $request->bearerToken();

        if (! is_string($token) || trim($token) === '') {
            return $this->falha($request, $canal, 'Informe um token Bearer válido.', 401);
        }

        $inicio = hrtime(true);
        try {
            // SistAut valida o JWT da sessão ou da API.
            $resposta = Http::sistaut('GET', '/usuarios/autenticacao', token: $token);
        } catch (ConnectionException) {
            return $this->falha($request, $canal, 'Serviço de autenticação indisponível.', 503, [
                'X-Sisaut-Duration-Ms' => (string) round((hrtime(true) - $inicio) / 1_000_000),
            ]);
        }

        $cabecalhos = [
            'X-Sisaut-Http-Status' => (string) $resposta->status(),
            'X-Sisaut-Duration-Ms' => (string) round((hrtime(true) - $inicio) / 1_000_000),
        ];

        if ($resposta->unauthorized()) {
            file_put_contents('php://stderr', 'Token inválido.'.PHP_EOL);
            if ($canal === 'web') {
                $request->session()->forget([self::TOKEN_SESSAO, self::NOME_SESSAO]);
            }

            $motivo = $resposta->json('msg_erro');
            $mensagem = in_array($motivo, ['Token inválido.', 'Token expirado.', 'Token revogado.'], true)
                ? $motivo : 'Token inválido.';

            return $this->falha($request, $canal, $mensagem, 401, $cabecalhos);
        }

        $idUsuario = $resposta->json('res.idusuario') ?? $resposta->json('idusuario');
        if (! $resposta->ok() || $resposta->json('num_erro', 0) !== 0
            || ! is_string($idUsuario) || trim($idUsuario) === '') {
            return $this->falha($request, $canal, 'Resposta inválida do serviço de autenticação.', 502, $cabecalhos);
        }

        $request->attributes->set(self::TOKEN_AUTENTICADO, $token);
        $request->attributes->set(self::USUARIO_AUTENTICADO, $idUsuario);
        file_put_contents('php://stderr', 'Token válido.'.PHP_EOL);
        $resultado = $next($request);
        $resultado->headers->add([...$cabecalhos, 'X-Sisaut-Status' => 'token-validated']);

        return $resultado;
    }

    private function falha(Request $request, string $canal, string $mensagem, int $status, array $cabecalhos = []): Response
    {
        if ($status === 401 && $request->routeIs('disponibilidade.web')) {
            $request->session()->flash('falha_autenticacao', isset($cabecalhos['X-Sisaut-Http-Status'])
                ? $mensagem : 'Entre com sua conta do SisAUT.');
        }

        if ($canal === 'api' || $request->routeIs('disponibilidade.web')) {
            return response()->json(['erro' => $mensagem], $status, $cabecalhos);
        }
        if ($status === 401) {
            $mensagem = isset($cabecalhos['X-Sisaut-Http-Status'])
                ? $mensagem
                : 'Entre com sua conta do SisAUT.';

            if (! $request->expectsJson()) {
                $this->guardarDestino($request);

                return redirect()->route('login')->withErrors(['login' => $mensagem]);
            }
        }
        if ($request->expectsJson()) {
            return response()->json(['message' => $mensagem], $status, $cabecalhos);
        }

        return response($mensagem, $status, $cabecalhos);
    }

    private function guardarDestino(Request $request): void
    {
        $rota = match ($request->route()->getName()) {
            'reservas.store' => 'reservas.nova',
            'reservas.atualizar' => 'reservas.editar',
            'reservas.excluir' => 'reservas',
            default => $request->isMethod('GET') ? $request->route()->getName() : null,
        };
        $parametros = match ($rota) {
            'consultar-disponibilidade', 'conta', 'reservas' => [],
            'reservas.nova' => array_filter([
                'laboratorio' => filter_var(
                    $request->isMethod('GET') ? $request->query('laboratorio') : $request->input('laboratorio_id'),
                    FILTER_VALIDATE_INT,
                    ['options' => ['min_range' => 1]],
                ),
            ]),
            'reservas.editar' => filter_var($request->route('reserva'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
                ? ['reserva' => $request->route('reserva')]
                : null,
            default => null,
        };

        if ($parametros !== null) {
            $request->session()->put(self::DESTINO_SESSAO, route($rota, $parametros, false));
        }
    }
}
