<?php

namespace App\Http\Controllers;

use App\Http\Middleware\AutenticarSisAut;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class SisAutController extends Controller
{
    public function signin(Request $request): JsonResponse
    {
        $dados = $request->isJson() ? json_decode($request->getContent(), true) : null;

        return $this->autenticar($dados['email'] ?? null, $dados['senha'] ?? null);
    }

    public function login(Request $request): RedirectResponse
    {
        $email = $request->input('email');
        $resposta = $this->autenticar($email, $request->input('senha'));
        $dados = $resposta->getData(true);

        if ($resposta->getStatusCode() !== 200) {
            return redirect()->route('login')
                ->withInput(is_string($email) ? ['email' => $email] : [])
                ->withErrors(['login' => $dados['msg_erro']]);
        }

        $nome = $dados['res']['nome'] ?? null;
        $sessao = $request->session();
        $sessao->regenerate(true);
        $sessao->put([
            AutenticarSisAut::TOKEN_SESSAO => $dados['res']['token'],
            AutenticarSisAut::NOME_SESSAO => is_string($nome) && trim($nome) !== '' ? $nome : trim($email),
        ]);

        file_put_contents('php://stderr', 'JWT armazenado na sessão.'.PHP_EOL);
        $destino = $sessao->pull(AutenticarSisAut::DESTINO_SESSAO, route('consultar-disponibilidade', [], false));

        return redirect()->to($destino)->with('login_sucesso', 'Login realizado com sucesso.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        file_put_contents('php://stderr', 'Sessão encerrada.'.PHP_EOL);

        return redirect()->route('login')->with('sucesso', 'Sessão encerrada.');
    }

    private function autenticar(mixed $email, mixed $senha): JsonResponse
    {
        if (! is_string($email) || trim($email) === ''
            || ! is_string($senha) || $senha === '' || strlen($senha) > 72) {
            return $this->erro('Dados incompletos ou inválidos', 400);
        }

        $inicio = hrtime(true);

        try {
            // LOGIN-01 · Laravel envia as credenciais ao SistAut.
            $resposta = Http::sistaut('POST', '/usuarios/signin', [
                'email' => trim($email),
                'senha' => $senha,
            ]);
        } catch (ConnectionException) {
            return $this->erro('Servidor de autenticação indisponível.', 503, [
                'X-Sisaut-Duration-Ms' => (string) round((hrtime(true) - $inicio) / 1_000_000),
            ]);
        }

        $status = $resposta->status();
        $cabecalhos = [
            'X-Sisaut-Http-Status' => (string) $status,
            'X-Sisaut-Duration-Ms' => (string) round((hrtime(true) - $inicio) / 1_000_000),
        ];
        // LOGIN-04 · Laravel recebe o JSON e confere a resposta.
        $retorno = $resposta->json();

        if (! in_array($status, [200, 400, 401], true)
            || ! is_string($retorno['msg'] ?? null)
            || ! is_string($retorno['msg_erro'] ?? null)
        ) {
            return $this->erro('Resposta inválida do servidor de autenticação.', 502, $cabecalhos);
        }

        if ($status === 200 && ($retorno['num_erro'] ?? null) === 1
            && $retorno['msg_erro'] !== '' && ! isset($retorno['res']['token'])) {
            return $this->erro($retorno['msg_erro'], 401, $cabecalhos);
        }

        if (($retorno['num_erro'] ?? null) !== ($status === 200 ? 0 : 1)
            || ($status === 200 && (! is_string($retorno['res']['token'] ?? null) || trim($retorno['res']['token']) === ''))) {
            return $this->erro('Resposta inválida do servidor de autenticação.', 502, $cabecalhos);
        }

        if ($status === 200) {
            file_put_contents('php://stderr', 'JWT recebido.'.PHP_EOL);
            $cabecalhos['X-Sisaut-Status'] = 'token-issued';
        }

        return response()->json($retorno, $status, $cabecalhos);
    }

    private function erro(string $mensagem, int $status, array $cabecalhos = []): JsonResponse
    {
        return response()->json([
            'msg' => '',
            'msg_erro' => $mensagem,
            'num_erro' => 1,
            'res' => null,
        ], $status, $cabecalhos);
    }
}
