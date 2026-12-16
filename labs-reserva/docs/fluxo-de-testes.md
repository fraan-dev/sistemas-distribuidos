# Testes locais e em rede

Prepare as dependências conforme o [README](../../README.md). Execute a suíte em `labs-reserva` com `php vendor/bin/pest tests/Feature --do-not-cache-result`. O phpunit.xml configura SQLite em memória. Confira a ausência de configuração em cache e de variáveis externas que substituam o banco de teste. Os testes simulam o SistAUT. Valide o HTTP real separadamente.

## Demonstração com duas máquinas

Use uma rede privada de laboratório, sem dados reais. O tráfego HTTP não tem criptografia e o JWT dura uma hora. Combine o teste com a equipe. Não publique a porta na internet. Mantenha o Express em localhost na máquina A. Na raiz, execute em um terminal:

```powershell
Set-Location .\sistaut
node index.js
```

No segundo terminal, substitua o Laravel local pelo processo abaixo durante a demonstração. Use o IPv4 da interface da rede da turma mostrado por `ipconfig`. A base temporária começa vazia e recebe os laboratórios fictícios do seeder. Interrompa em caso de erro. Não execute com configuração em cache.

```powershell
Set-Location .\labs-reserva
ipconfig
$ip = Read-Host 'IPv4 da máquina A na rede da turma'
if (Test-Path bootstrap/cache/config.php) { throw 'Configuração em cache. Interrompa o teste.' }
$env:APP_DEBUG = 'false'
$env:DB_CONNECTION = 'sqlite'
$env:DB_URL = ''
$env:DB_DATABASE = (New-TemporaryFile).FullName
$env:SISAUT_URL = 'http://localhost:3000'
php artisan migrate --seed
if ($LASTEXITCODE -ne 0) { throw 'Falha ao preparar a base fictícia' }
php artisan serve --host=$ip --port=8000
```

Na máquina A, abra `http://IP_DA_MAQUINA_A:8000/cadastro`. Crie Aluno A (`aluno.a@example.invalid`, senha fictícia `TesteA123`) e Aluno B (`aluno.b@example.invalid`, senha fictícia `TesteB123`). O cadastro exige confirmação de senha. Uma repetição deve indicar e-mail já cadastrado. As contas ficam no JSON local mesmo com o SQLite de demonstração. Reinicie o Express com Ctrl+C e `node index.js` e entre com cada conta para conferir a persistência. Não apague a base de usuários.

Na máquina B, use PowerShell. O teste consulta sem gravar reservas. O login devolve uma resposta com a identidade de demonstração. Não imprima o JWT.

```powershell
$ip = Read-Host 'IPv4 da máquina A'
Test-NetConnection -ComputerName $ip -Port 8000
$base = "http://${ip}:8000/api"
$dados = @{ email = 'aluno.b@example.invalid'; senha = 'TesteB123' } | ConvertTo-Json
$login = Invoke-RestMethod -Method Post -Uri "$base/usuarios/signin" -ContentType 'application/json' -Body $dados
$lab = Invoke-RestMethod -Uri "$base/laboratorios"
$id = $lab[0].id
$consulta = "$base/laboratorios/$id/disponibilidade?data=2031-06-18&hora_inicio=08:00&hora_fim=10:00"
$headers = @{ Authorization = "Bearer $($login.res.token)"; Accept = 'application/json' }
Invoke-RestMethod -Uri $consulta -Headers $headers
Remove-Variable login, headers
curl.exe -i -H "Accept: application/json" "$consulta"
```

Espere HTTP 200 com `disponivel: true` antes da reserva e 401 na última chamada sem token. Entre como Aluno A e crie uma reserva fictícia pela interface da máquina A no mesmo laboratório, dia e intervalo. Repita a consulta autenticada e confira `false`. Em Minhas reservas, B não deve ver a reserva de A. Com o JWT de B, editar ou excluir uma reserva de A pela API deve retornar 404. No Postman use **Body → raw → JSON** para o login e **Authorization → Bearer Token** para a consulta. No Swagger abra `http://IP_DA_MAQUINA_A:8000/api-docs` e use **Authorize**. O JSON fica em `/api/docs`.

Se a conexão falhar, confira endereço, porta, isolamento entre clientes da rede e permissões do firewall com o responsável pelo laboratório. Registre somente status e resultado, sem tokens. Ao terminar, pressione Ctrl+C no servidor de demonstração e feche o terminal para descartar as variáveis. O arquivo temporário indicado por `$env:DB_DATABASE` é exclusivo da demonstração. Volte à execução local do README em outro terminal.
