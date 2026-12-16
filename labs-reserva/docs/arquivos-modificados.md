# Mapa dos arquivos

| Responsabilidade | Arquivos |
|---|---|
| Login e encerramento da sessão | [SisAutController](../app/Http/Controllers/SisAutController.php) e [rotas web](../routes/web.php) |
| Proteção das operações | [AutenticarSisAut](../app/Http/Middleware/AutenticarSisAut.php) |
| Endereço do SistAUT e envio HTTP | [Configuração](../config/services.php) e [AppServiceProvider](../app/Providers/AppServiceProvider.php) |
| Consulta e tela | [DisponibilidadeController](../app/Http/Controllers/DisponibilidadeController.php) e [JavaScript](../public/js/consultar-disponibilidade.js) |
| Reservas e interface externa | [Rotas da API](../routes/api.php) e [Reserva](../app/Models/Reserva.php) |
| Cadastro individual | [Cadastro](../resources/views/cadastro.blade.php), [login](../resources/views/login.blade.php) e [SistAUT](../../sistaut/api/usuarios.js) |
| Documentação | [OpenAPI](../public/openapi.json), [tela Swagger](../resources/views/api-docs.blade.php) e [recursos locais](../public/swagger/) |
| Testes Laravel | [SisAutIntegracaoTest](../tests/Feature/SisAutIntegracaoTest.php) |
| Serviços do professor e da equipe | [Rotas](../../sistaut/config/routes.js), [usuários](../../sistaut/api/usuarios.js), [Passport](../../sistaut/config/passport.js) e [disponibilidade](../../sistaut/api/laboratorios.js) |

O CSS e o bundle JavaScript são cópias sem alterações do pacote swagger-ui-dist 5.36.0. A distribuição local inclui [licença](../public/swagger/LICENSE), [aviso](../public/swagger/NOTICE) e [licenças do bundle](../public/swagger/swagger-ui-bundle.js.LICENSE.txt).
