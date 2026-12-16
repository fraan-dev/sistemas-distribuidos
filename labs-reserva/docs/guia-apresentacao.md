# Apresentação da Unidade 2

## Antes de começar

Prepare os dois terminais e a [base de demonstração](fluxo-de-testes.md). Para ensaiar localmente, use 127.0.0.1 na porta 8000 e localhost na porta 3000. Use dados fictícios e evite projetar credenciais, cabeçalhos de autorização e o conteúdo do arquivo de usuários.

## Demonstração em cinco minutos

1. **Cadastro e persistência.** Na tela de login, clique em Criar conta. Cadastre A e B com e-mails diferentes. Mostre o caminho do JSON e o código de [signup](../../sistaut/api/usuarios.js). Explique que o bcrypt produz um hash e cada conta recebe um UUID. Repetir o e-mail retorna 409 no Express. Reinicie o Express e faça login.
2. **Autenticação.** Mostre o POST do [Laravel](../app/Http/Controllers/SisAutController.php) para o signin. O SistAUT localiza o e-mail, compara a senha e emite um JWT com idusuario e exp. No navegador, a sessão guarda o JWT. O [middleware](../app/Http/Middleware/AutenticarSisAut.php) também aceita o Bearer na API. O [Passport](../../sistaut/config/passport.js) valida a assinatura e a expiração.
3. **Proteção no Postman.** Importe a coleção atualizada de Downloads. Execute 01 a 12 em ordem. O primeiro teste cria uma conta fictícia por execução. Mostre cadastro duplicado (409), login inválido (401), validação (200), consulta sem token e com token inválido (401) e autorizada (200). Use um intervalo livre na etapa 10. A etapa 11 simula conflito no Express sem gravar.
4. **Serviço distribuído.** Como A, consulte um horário livre, reserve e consulte novamente. No Network mostre o JSON do Laravel. Nos terminais mostre o GET de validação e o POST de disponibilidade. O [controller](../app/Http/Controllers/DisponibilidadeController.php) envia os horários e o [Express](../../sistaut/api/laboratorios.js) compara os intervalos. O resultado muda de true para false.
5. **Isolamento.** Saia e tente abrir /reservas. Entre como B. A reserva de A continua ocupando o horário, mas B só vê suas próprias reservas. O logout local encerra a sessão. Uma cópia do JWT expira em uma hora.
6. **Interoperabilidade.** Abra /api-docs. Convide outro grupo a testar a API pela rede com uma conta cadastrada pelo formulário. Mostre a resposta JSON e registre o status. Só declare o acesso externo validado após o teste em outra máquina.

## Frase de encerramento

O Laravel usa HTTP e JSON para consumir a autenticação e o cálculo de disponibilidade do SistAUT. Cada usuário administra suas reservas no Laravel. A API permite que outro grupo consulte a disponibilidade sem acessar nosso SQLite.
