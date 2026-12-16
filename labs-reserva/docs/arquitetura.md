# Arquitetura do LabsReserva

## Visão geral

O LabsReserva usa dois processos independentes. O Laravel, na porta `8000`, serve a aplicação Blade, mantém as sessões e grava os laboratórios e as reservas no SQLite. O SistAut, na porta `3000`, cadastra usuários, autentica credenciais, emite e valida JWTs e calcula a disponibilidade a partir dos intervalos recebidos.

```mermaid
flowchart LR
    Cliente[Browser ou cliente de API] -->|HTTP na porta 8000| Laravel[Laravel]
    Laravel -->|HTTP na porta 3000| Express[SistAut / Express]
    Laravel --- Reservas[(SQLite: laboratórios e reservas)]
    Express --- Usuarios[(JSON local: usuários)]
```

Clientes podem também consumir os endpoints do Express diretamente pela porta `3000`.

## Cadastro e autenticação

1. O formulário Laravel encaminha o cadastro ao Express, que persiste nome, e-mail normalizado, identificador e hash bcrypt no arquivo local de usuários.
2. No login, o Express verifica a senha cadastrada e emite o JWT com identificador e expiração. A validade padrão é de 3.600 segundos.
3. O formulário dedicado em `/login` abre uma sessão Laravel e encaminha o usuário à página protegida que ele tentou acessar ou à consulta de horários. As páginas web usam essa sessão. **Sair** encerra a sessão do Laravel.
4. Em **Minha conta**, o usuário pode copiar o JWT para executar uma operação de API. No Swagger, deve colá-lo manualmente em **Authorize**. Clientes também podem obter o JWT em `res.token` pela API de login e enviá-lo em `Authorization: Bearer TOKEN`.
5. A validação do token no SistAut verifica assinatura, expiração e usuário cadastrado. Logs do servidor mostram método, rota, status e campos de resposta permitidos.

## Consulta de disponibilidade

As rotas de consulta do Laravel recebem o laboratório, a data e o intervalo. A interface usa a sessão e a API exige Bearer. O Laravel reúne os horários já reservados para aquele laboratório na data solicitada e envia os intervalos ao serviço Express. O Express compara os horários recebidos e devolve `disponivel: true` ou `false`. Intervalos adjacentes são permitidos. O cálculo não cria uma reserva.

A criação e a alteração de reservas continuam no Laravel, com verificação de conflito no banco. Criação, alteração e exclusão exigem autenticação.

## Documentação das APIs

| Serviço | Swagger UI | OpenAPI JSON |
| --- | --- | --- |
| Laravel | Porta `8000`, caminho `/api-docs` | Porta `8000`, caminho `/api/docs` |
| SistAut | Porta `3000`, caminho `/api-docs` | Porta `3000`, caminho `/api/docs` |

Cada especificação usa a origem pela qual foi aberta. A sessão Laravel e a autorização Bearer do Swagger são independentes. Em outro computador, substitua `localhost` pelo endereço atual do computador servidor. Os arquivos do Swagger UI são instalados por `npm ci` dentro de `servidor-express`.

## Comparação com o projeto de referência

Os caminhos da coluna de referência são relativos à raiz de `seminario-svelte-main.zip`. Para o servidor Express do modelo, o ZIP contém a descrição da integração e aponta para um repositório separado.

| Requisito da atividade | Evidência no ZIP de referência | Evidência no LabsReserva |
| --- | --- | --- |
| Colocar o servidor de autenticação para funcionar com o microserviço `signin` | `docs/arquitetura.md` descreve o Express verificando as credenciais e devolvendo o JWT. `src/routes/login/+page.server.js:13` chama `POST /usuarios/signin`. | O [Express registra `POST /usuarios/signin`](../servidor-express/config/routes.js#L23). A [função de login](../servidor-express/api/usuarios.js#L55) verifica a senha cadastrada e gera um JWT com expiração. |
| Fazer o Laravel se comunicar com o servidor de autenticação | `src/routes/login/+page.server.js:13` encaminha o login por HTTP e a linha 41 grava o token no cookie de sessão do SvelteKit. `src/lib/servidor/autenticacao.js:1` recupera o token para as requisições protegidas. | O [login web](../app/Http/Controllers/SisAutController.php#L68) usa sessão Laravel. A [requisição HTTP ao Express](../app/Http/Controllers/SisAutController.php#L115) envia as credenciais, e o [middleware](../app/Http/Middleware/AutenticarSisAut.php#L51) extrai e valida o token conforme o canal. |
| Disponibilizar um novo serviço de consulta de disponibilidade de laboratórios | `src/routes/api/dados/+server.js:14` expõe uma operação do domínio do modelo e a linha 22 chama `/tarefas` no Express. O exemplo é de tarefas. | A [API Laravel de disponibilidade](../routes/api.php#L11) recebe os filtros. O [controller](../app/Http/Controllers/DisponibilidadeController.php#L14) consulta o banco e chama o [serviço de disponibilidade do Express](../servidor-express/config/routes.js#L34), que [calcula a sobreposição](../servidor-express/api/laboratorios.js#L23). |
| Disponibilizar uma interface para que outros grupos possam consumir os serviços | `src/routes/api-docs/+page.svelte:19` monta a interface Swagger e `src/routes/api/docs/+server.js:4` fornece o OpenAPI em JSON. `docs/arquitetura.md` descreve o acesso nas duas aplicações. | O [Swagger Laravel](../routes/web.php#L24) e o [Swagger Express](../servidor-express/config/routes.js#L41) expõem documentação e permitem testar os endpoints com **Authorize**. Ambos usam a própria origem. |

Veja o [fluxo de testes](fluxo-de-testes.md) e o [guia de apresentação](guia-apresentacao.md).
