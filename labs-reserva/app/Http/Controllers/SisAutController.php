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
            'email' => ['required', 'string', 'email', 'max:254'],
            'senha' => ['required', 'string', 'min:6', 'same:confirmarSenha'],
            'confirmarSenha' => ['required', 'string'],
        ], [
            'nome.required' => 'Informe seu nome.',
            'email.required' => 'Informe seu e-mail.',
            'email.email' => 'Informe um e-mail válido.',
            'senha.required' => 'Informe uma senha.',
            'senha.min' => 'A senha deve ter pelo menos 6 caracteres.',
            'senha.same' => 'As senhas não coincidem.',
            'confirmarSenha.required' => 'Confirme sua senha.',
        ]);

        $campos = $request->only('nome', 'email');
        if (strlen($dados['senha']) > 72) {
            return back()->withInput($campos)->withErrors(['senha' => 'A senha deve ter até 72 bytes.']);
        }

        try {
            $resposta = Http::sistaut('POST', '/usuarios/signup', $dados);
        } catch (ConnectionException) {
            return back()->withInput($campos)->withErrors(['cadastro' => 'Servidor de autenticação indisponível.']);
        }

        if ($resposta->created() && $resposta->json('num_erro') === 0 && $resposta->json('res.idusuario')) {
            return redirect()->route('login')->with('sucesso', 'Cadastro realizado com sucesso.');
        }

        $mensagem = match ($resposta->status()) {
            409 => 'E-mail já cadastrado.',
            400 => 'Confira os dados informados.',
            default => 'Não foi possível confirmar o cadastro.',
        };

        return back()->withInput($campos)->withErrors(['cadastro' => $mensagem]);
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
