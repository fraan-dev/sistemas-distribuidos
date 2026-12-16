# Fluxo de testes

## Preparar o ambiente

Na raiz do repositório, instale as dependências do PHP com `composer install`. Em uma instalação nova, copie `.env.example` para `.env`, gere a chave com `php artisan key:generate`, crie `database/database.sqlite` se ainda não existir e execute `php artisan migrate --seed`. Mantenha `SISAUT_URL=http://localhost:3000` se os dois servidores estiverem no mesmo computador.

Em outro terminal, entre em `servidor-express` e execute `npm ci`. No PowerShell, o bloco a seguir prepara o `.env` na primeira configuração, gera o segredo local sem imprimi-lo e inicia o Express:

```powershell
if (-not (Test-Path .env)) {
    $segredoSistAut = node -e "process.stdout.write(require('node:crypto').randomBytes(32).toString('hex'))"
    @("SISAUT_JWT_SECRET=$segredoSistAut", "SISAUT_JWT_TTL_SECONDS=3600") |
        Set-Content -LiteralPath .env -Encoding ascii
    Remove-Variable segredoSistAut
}
npm start
```

Se o arquivo já foi copiado, preencha `SISAUT_JWT_SECRET` com um segredo local antes de iniciar. Para subir o Laravel, volte ao terminal na raiz e execute:

```powershell
php artisan serve --host=0.0.0.0 --port=8000
```

## Verificar os dois serviços

1. Abra `http://localhost:3000/api-docs`. Envie `POST /usuarios/signup` com nome, e-mail novo, senha e confirmação. Espere `201`. Repita o cadastro e espere `409`.
2. Use `POST /usuarios/signin` com a senha correta. Espere `200` e um JWT em `res.token`. Uma senha incorreta ou e-mail desconhecido deve retornar `401`.
3. Em **Authorize**, informe o JWT emitido, sem digitar o prefixo `Bearer`. Execute `GET /usuarios/autenticacao` e espere `200` com o identificador. Teste também sem token e com token inválido. Ambos devem retornar `401`.
4. No Swagger do Express, use `POST /laboratorios/{laboratorio}/disponibilidade`. Envie `reservas: []` para testar o resultado disponível. Repita com uma reserva que se sobreponha ao intervalo e espere `disponivel: false`.
5. Abra `http://localhost:8000/api-docs`, execute `GET /api/laboratorios` e anote um identificador da resposta. Autorize com o mesmo JWT e consulte `GET /api/laboratorios/{laboratorio}/disponibilidade`. O Laravel envia os horários ao Express e devolve o resultado em JSON.
6. Na interface Laravel, abra a consulta sem estar conectado. Confira o redirecionamento para `/login`. Use **Criar conta** se precisar de uma conta, faça login e confirme o retorno à consulta. Abra horários, reservas e a criação de reserva sem repetir o login enquanto a sessão for válida.
7. Clique no seu nome no menu para abrir **Minha conta** e expanda **Token para o Swagger**. Use **Copiar token** e cole-o manualmente em **Authorize** em cada documentação que quiser testar. A consulta web usa a sessão.
8. Crie uma reserva pelo Swagger com um token válido, repita a mesma reserva para confirmar o conflito `422` e consulte o horário ocupado. Em uma reserva de teste, verifique também alteração e exclusão. Sem token, as operações protegidas da API devem retornar `401`.
9. Use **Sair** e tente reabrir **Minha conta** e a consulta na interface. Ambas devem levar ao login. O logout do Laravel encerra a sessão web, independentemente da autorização manual configurada no Swagger.
10. A partir de outro computador na mesma rede, abra as duas interfaces Swagger usando o endereço atual do servidor e as portas `8000` e `3000`. Execute uma consulta em cada interface.

## Conferir os registros no terminal

Procure a operação, o método, a rota, o status e o JSON de resposta sanitizado. Verifique cadastro, login, validação do token e consulta de disponibilidade. Senha, hash e JWT completo ficam fora dos registros.

## Executar os testes automatizados

- Laravel, na raiz do projeto: `php artisan test`.
- Express, dentro de `servidor-express`: `npm test`.

O roteiro manual complementa os testes automatizados, especialmente para verificar a comunicação entre os processos e o acesso pela rede.

## Resultados verificados

| Verificação | Resultado |
| --- | --- |
| Suíte Laravel (Pest) | 20 testes aprovados, com 99 asserções. |
| Suíte Express | 7 testes aprovados. |
| Cadastro e login entre os serviços | Duas contas cadastradas pelo Laravel. Foram verificados rejeição de e-mail duplicado, login incorreto, criação da sessão, retorno à reserva depois do login e logout. |
| Persistência do cadastro | O cadastro continuou acessível após reiniciar o Express. |
| Disponibilidade e reservas | Foi possível consultar um horário livre, criar a reserva pela web, consultar um horário ocupado e confirmar a recusa da sobreposição. |
| Autenticação da API | A consulta recusou a requisição sem Bearer mesmo com o cookie da sessão e aceitou o JWT válido enviado no cabeçalho. |
| Terminal | Os quatro registros de operação foram verificados quanto à presença de método, rota, status e resposta sanitizada. |
| Swagger | `/api-docs` e `/api/docs` responderam `200` nas duas aplicações. No Chrome, **Authorize**, **Try it out** e **Execute** enviaram o Bearer e receberam `401` com um JWT inválido de teste. A aceitação do JWT válido foi verificada separadamente por HTTP. |
| Layout | Home, laboratórios, reservas, login e cadastro ficaram sem rolagem horizontal no Chrome, em larguras de 390 e 1280 px. |

Os testes HTTP foram executados com os servidores em ambiente isolado. O acesso por outro computador do laboratório ainda precisa ser validado.
