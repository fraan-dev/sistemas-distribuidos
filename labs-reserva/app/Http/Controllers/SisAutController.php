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
    public function signup(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:254'],
            'senha' => ['required', 'string', 'min:6', 'same:confirmarSenha'],
            'confirmarSenha' => ['required', 'string'],
        ], [
            'nome.required' => 'Informe seu nome completo.',
            'email.required' => 'Informe seu e-mail.',
            'email.email' => 'Informe um e-mail válido.',
            'senha.required' => 'Informe uma senha.',
            'senha.min' => 'A senha deve ter pelo menos 6 caracteres.',
            'senha.same' => 'A confirmação deve ser igual à senha.',
            'confirmarSenha.required' => 'Confirme a senha.',
        ]);
        $dadosVisiveis = $request->only(['nome', 'email']);

        if (strlen($dados['senha']) > 72) {
            return back()->withInput($dadosVisiveis)->withErrors(['senha' => 'A senha deve ter até 72 bytes.']);
        }

        try {
            // Laravel envia o cadastro ao SistAut.
            $resposta = Http::sistaut('POST', '/usuarios/signup', $dados,
                $request->attributes->get(AutenticarSisAut::TOKEN_AUTENTICADO));
        } catch (ConnectionException) {
            return back()->withInput($dadosVisiveis)
                ->withErrors(['cadastro' => 'Servidor de autenticação indisponível. Tente novamente.']);
        }

        if ($resposta->created() && $resposta->json('num_erro') === 0
            && is_string($resposta->json('res.idusuario'))) {
            return redirect()->route('conta')->with('sucesso', 'Cadastro realizado.');
        }

        $mensagem = $resposta->json('msg_erro');
        if (in_array($resposta->status(), [400, 409], true) && is_string($mensagem) && $mensagem !== '') {
            return back()->withInput($dadosVisiveis)->withErrors(['cadastro' => $mensagem]);
        }

        return back()->withInput($dadosVisiveis)
            ->withErrors(['cadastro' => 'Não foi possível confirmar o cadastro. Tente novamente.']);
    }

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

        $destino = $sessao->pull(AutenticarSisAut::DESTINO_SESSAO, route('consultar-disponibilidade', [], false));

        return redirect()->to($destino)->with('login_sucesso', 'Login realizado com sucesso.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $token = $request->session()->get(AutenticarSisAut::TOKEN_SESSAO);
        $revogacao = is_string($token) && $token !== '' ? $this->revogar($token) : null;
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $retorno = redirect()->route('login')->with('sucesso', 'Sessão encerrada.');
        if ($revogacao !== null && $revogacao->getStatusCode() !== 200) {
            $retorno->withErrors(['logout' => 'Não foi possível confirmar a revogação do token.']);
        }

        return $retorno;
    }

    public function logoutApi(Request $request): JsonResponse
    {
        $token = $request->bearerToken();

        return $token ? $this->revogar($token) : $this->erro('Token inválido.', 401);
    }

    private function revogar(string $token): JsonResponse
    {
        try {
            $resposta = Http::sistaut('POST', '/usuarios/logout', token: $token);
        } catch (ConnectionException) {
            return $this->erro('Não foi possível confirmar a revogação do token. SistAUT indisponível.', 503);
        }

        if ($resposta->ok() && $resposta->json('num_erro') === 0
            && $resposta->json('msg') === 'Sessão encerrada.') {
            return response()->json($resposta->json());
        }

        if ($resposta->unauthorized()) {
            $motivo = $resposta->json('msg_erro');

            return $this->erro(in_array($motivo, ['Token inválido.', 'Token expirado.', 'Token revogado.'], true)
                ? $motivo : 'Token inválido.', 401);
        }

        return $this->erro('Não foi possível confirmar a revogação do token.', 502);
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
