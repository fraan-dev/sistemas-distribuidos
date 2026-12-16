# Roteiro de apresentação da Unidade 2

Use a [base fictícia de demonstração](fluxo-de-testes.md). Mostre apenas os resultados, sem projetar senhas, hashes ou tokens.

1. Abra os terminais do Laravel (8000) e do SistAUT (3000). Localize o `signin` e a rota protegida em [routes.js](../../sistaut/config/routes.js).
2. Entre pelo navegador. Mostre no [controller](../app/Http/Controllers/SisAutController.php) onde o JWT fica na sessão e no [middleware](../app/Http/Middleware/AutenticarSisAut.php) onde ele é validado. A API exige o Bearer mesmo se o navegador estiver autenticado.
3. Consulte um laboratório livre das 08h às 10h. Aponte o POST no [controller de disponibilidade](../app/Http/Controllers/DisponibilidadeController.php) e a comparação em [laboratorios.js](../../sistaut/api/laboratorios.js).
4. Reserve o intervalo e consulte novamente. Mostre a mudança de `true` para `false` e a mensagem de horário ocupado. O banco pertence ao Laravel.
5. Abra o Swagger do Laravel. Peça ao outro grupo para executar a consulta sem JWT (401) e com JWT (200). Mostre os métodos e status nos terminais.
6. Clique em Sair e tente abrir `/reservas`. A tela de login deve reaparecer. Explique que a sessão terminou e que o cliente da API deve descartar sua cópia do JWT.

Anote o resultado da segunda máquina. Uma consulta ao próprio localhost comprova o fluxo local, mas não verifica o acesso pela rede.
