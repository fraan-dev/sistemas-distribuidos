# Arquivos e responsabilidades

## Laravel

| Arquivo | Responsabilidade |
| --- | --- |
| [`routes/api.php`](../routes/api.php) | Expõe login JSON, disponibilidade, listagens e operações de reserva para clientes HTTP. As operações protegidas usam Bearer. |
| [`routes/web.php`](../routes/web.php) | Define cadastro, login dedicado, logout, conta, consulta e documentação. As páginas protegidas usam a sessão. |
| [`SisAutController.php`](../app/Http/Controllers/SisAutController.php) | Encaminha cadastro e login ao Express. O login web abre a sessão e o logout a encerra. |
| [`AutenticarSisAut.php`](../app/Http/Middleware/AutenticarSisAut.php) | Valida o JWT de sessão para a web ou o Bearer para a API, com retorno ao destino após login no fluxo web. |
| [`DisponibilidadeController.php`](../app/Http/Controllers/DisponibilidadeController.php) | Consulta os horários existentes e delega o cálculo de disponibilidade ao Express. |
| [`cadastro.blade.php`](../resources/views/cadastro.blade.php), [`login.blade.php`](../resources/views/login.blade.php) e [`conta.blade.php`](../resources/views/conta.blade.php) | Separam cadastro, login e conta. A conta oferece a cópia do token para autorização manual no Swagger. |
| [`consultar-disponibilidade.blade.php`](../resources/views/consultar-disponibilidade.blade.php), [`nova-reserva.blade.php`](../resources/views/nova-reserva.blade.php) e [`editar-reserva.blade.php`](../resources/views/editar-reserva.blade.php) | Mantêm os formulários de consulta e reserva com sessão, separados da autenticação. |
| [`layouts/app.blade.php`](../resources/views/layouts/app.blade.php), [`home.blade.php`](../resources/views/home.blade.php), [`laboratorios.blade.php`](../resources/views/laboratorios.blade.php) e [`reservas.blade.php`](../resources/views/reservas.blade.php) | Organizam navegação, acesso à conta e às páginas de reserva. |
| [`consultar-disponibilidade.js`](../public/js/consultar-disponibilidade.js) e [`app.css`](../public/css/app.css) | Mantêm a consulta por sessão, o retorno visual e a cópia do token na conta. |
| [`api-docs.blade.php`](../resources/views/api-docs.blade.php) e [`openapi.json`](../public/openapi.json) | Carregam o Swagger UI local e documentam a API Laravel. |

## Express

A consolidação do login, da conta e da consulta web acontece no Laravel. Os arquivos abaixo descrevem o contrato Express mantido nessa consolidação.

| Arquivo | Responsabilidade |
| --- | --- |
| [`index.js`](../servidor-express/index.js) | Inicializa o Express e carrega os módulos via Consign. |
| [`config/routes.js`](../servidor-express/config/routes.js) | Define cadastro, login, validação de JWT, disponibilidade e documentação. |
| [`config/passport.js`](../servidor-express/config/passport.js) | Valida o Bearer JWT e a identidade cadastrada. |
| [`config/middlewares.js`](../servidor-express/config/middlewares.js) | Configura o processamento das requisições, o tratamento dos erros e os registros sanitizados. |
| [`api/usuarios.js`](../servidor-express/api/usuarios.js) | Trata cadastro, verificação de senha e emissão de JWT. |
| [`api/laboratorios.js`](../servidor-express/api/laboratorios.js) | Valida a entrada e calcula a disponibilidade pelo intervalo recebido. |
| [`lib/usuarios-store.js`](../servidor-express/lib/usuarios-store.js) | Persiste os usuários em JSON local. |
| [`package.json`](../servidor-express/package.json) e [`package-lock.json`](../servidor-express/package-lock.json) | Registram dependências, inicialização com Nodemon e comando de teste. |
| [`openapi.json`](../servidor-express/openapi.json) | Documenta os endpoints do Express. |

## Testes

Os testes ficam em [`tests/Feature`](../tests/Feature/) para Laravel e [`servidor-express/test`](../servidor-express/test/) para Express. O [fluxo de testes](fluxo-de-testes.md) descreve também os passos de verificação manual.
