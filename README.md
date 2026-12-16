<p align="center">
  <a href="https://laravel.com"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel"></a>
</p>

<p align="center">
  <a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Testes do framework Laravel"></a>
  <a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Downloads do Laravel"></a>
  <a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Versão publicada do Laravel"></a>
  <a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="Licença do Laravel"></a>
</p>

# Sistemas Distribuídos

Este repositório reúne os trabalhos das duas unidades da disciplina de Sistemas Distribuídos. Na primeira unidade, escolhemos o **Laravel** e desenvolvemos o **LabsReserva** para demonstrar como organizar reservas de laboratórios de informática. Na segunda, usamos o mesmo sistema para estudar a comunicação entre o Laravel e o **SistAUT**, servidor de autenticação desenvolvido com Node.js e Express.

> **Estado da integração** — O SistAUT passou pelos testes HTTP locais de autenticação, disponibilidade e Swagger. A comunicação de ponta a ponta pelo Laravel e o acesso por outra máquina ainda precisam ser validados.

## Unidade 1 — Apresentação do Laravel

A equipe deve ter até quatro integrantes, escolher um framework e pesquisar suas características e formas de uso. A apresentação deve incluir introdução, apresentação da ferramenta, vantagens e desvantagens em relação a outras ferramentas, um exemplo prático com pelo menos quatro telas e as referências da pesquisa.

### Exemplo prático

No LabsReserva, uma pessoa escolhe o laboratório, informa a data, os horários, o responsável e a finalidade da reserva. O sistema verifica se o período coincide com outra reserva do mesmo laboratório.

| Tela | O que demonstrar |
|---|---|
| [Início](labs-reserva/resources/views/home.blade.php) | Navegação pelo sistema |
| [Laboratórios](labs-reserva/resources/views/laboratorios.blade.php) | Consulta dos ambientes cadastrados |
| [Reservas](labs-reserva/resources/views/reservas.blade.php) | Listagem e exclusão de reservas |
| [Nova reserva](labs-reserva/resources/views/nova-reserva.blade.php) | Cadastro e validação dos horários |
| [Editar reserva](labs-reserva/resources/views/editar-reserva.blade.php) | Alteração de uma reserva existente |

As [rotas web](labs-reserva/routes/web.php) recebem as requisições. O Blade organiza as telas e os modelos [Laboratorio](labs-reserva/app/Models/Laboratorio.php) e [Reserva](labs-reserva/app/Models/Reserva.php) usam o Eloquent para consultar e gravar dados no SQLite. O cadastro, a consulta, a edição e a exclusão exemplificam as quatro operações de CRUD.

Os slides e a bibliografia da equipe ainda não foram incluídos.

---

## Unidade 2 — Comunicação entre servidores

A segunda avaliação usa o framework escolhido na primeira unidade. O novo serviço responde a uma pergunta do LabsReserva. O laboratório está livre no horário solicitado?

| Requisito da avaliação | Onde acompanhar a implementação |
|---|---|
| Colocar o servidor de autenticação em funcionamento com o microserviço `signin` | [Login no Express](sistaut/api/usuarios.js) e [validação JWT](sistaut/config/passport.js) |
| Comunicar o Laravel com o servidor de autenticação | [Controller de autenticação](labs-reserva/app/Http/Controllers/SisAutController.php) e [cliente HTTP](labs-reserva/app/Providers/AppServiceProvider.php) |
| Criar um novo serviço consumido pelo Laravel | [Consulta dos horários](labs-reserva/app/Http/Controllers/DisponibilidadeController.php) e [cálculo no Express](sistaut/api/laboratorios.js) |
| Disponibilizar uma interface para outros grupos | [Rotas da API Laravel](labs-reserva/routes/api.php) e [especificação OpenAPI](labs-reserva/public/openapi.json) |

### Como os servidores se comunicam

1. O Laravel envia as credenciais em JSON para `POST /usuarios/signin` no SistAUT.
2. O Express emite um JWT. Nas chamadas protegidas, o cliente envia `Authorization: Bearer <token>`.
3. O Laravel solicita a validação do token e consulta os horários reservados para o laboratório na data escolhida.
4. O Laravel envia o intervalo solicitado e os horários ocupados ao Express por HTTP.
5. O Express verifica a sobreposição e devolve o resultado em JSON. O Laravel apresenta a resposta ao cliente.

### Exemplo de disponibilidade

Corpo previsto para `POST /laboratorios/1/disponibilidade` no Express

```json
{
    "data": "2026-12-18",
    "hora_inicio": "08:00",
    "hora_fim": "10:00",
    "reservas": [
        { "hora_inicio": "10:00", "hora_fim": "12:00" }
    ]
}
```

A reserva existente começa exatamente quando a consulta termina. Os intervalos não se sobrepõem, então a resposta esperada é

```json
{
    "laboratorio_id": 1,
    "data": "2026-12-18",
    "hora_inicio": "08:00",
    "hora_fim": "10:00",
    "disponivel": true
}
```

### Interface para os outros grupos

Para consultar as reservas reais, o grupo acessa a API do Laravel. O Express calcula a disponibilidade usando os intervalos fornecidos pelo Laravel.

| Método e rota no Laravel | Uso |
|---|---|
| `POST /api/usuarios/signin` | Obter o JWT |
| `GET /api/laboratorios` | Consultar os identificadores dos laboratórios |
| `GET /api/laboratorios/{id}/disponibilidade` | Enviar `data`, `hora_inicio` e `hora_fim` com o JWT |

Com os dois servidores ativos, abra o Swagger do Laravel em `http://127.0.0.1:8000/api-docs` ou o do SistAUT em `http://localhost:3000/api-docs/`. O Laravel busca o CSS e o JavaScript do Swagger pelo HTTP do SistAUT. Acompanhe método, rota e resultado nos dois terminais. Na rede da turma, use o endereço IP do servidor Laravel e dados fictícios. Evite exibir credenciais, hashes ou tokens nos terminais.

---

## Estrutura e tecnologias

| Diretório | Tecnologias | Porta local |
|---|---|---|
| [labs-reserva](labs-reserva/) | PHP, Laravel, Blade, HTML, CSS, JavaScript, SQLite e Composer | 8000 |
| [sistaut](sistaut/) | Node.js, Express, Consign, Passport, JWT Simple e bcrypt-nodejs | 3000 |

## Preparação local no Windows

Use dois terminais PowerShell abertos na raiz do repositório. Os comandos abaixo preparam instalações novas. O banco local, as contas e os segredos de autenticação ficam fora do Git.

### Laravel

Com PHP compatível com o [composer.lock](labs-reserva/composer.lock), SQLite e Composer instalados, execute

```powershell
cd .\labs-reserva
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
composer install
if (-not (Select-String -Path .env -Pattern '^APP_KEY=.+' -Quiet)) { php artisan key:generate }
if (-not (Test-Path database/database.sqlite)) {
    New-Item -ItemType File database/database.sqlite
    php artisan migrate --seed
}
php artisan serve --host=127.0.0.1 --port=8000
```

O endereço padrão do SistAUT é `http://localhost:3000`. Para alterá-lo, configure `SISAUT_URL` no arquivo local `labs-reserva/.env`.

### SistAUT

O código original carrega `sistaut/.env` como módulo CommonJS. Com Node.js e npm instalados, crie um segredo local somente se o arquivo ainda não existir.

```powershell
cd .\sistaut
npm.cmd ci
if (-not (Test-Path .env)) {
    $segredo = node -p "require('node:crypto').randomBytes(32).toString('hex')"
    Set-Content -Path .env -Encoding ascii -Value "module.exports = { authSecret: '$segredo' }"
}
npm.cmd start
```

### Primeira conta em uma instalação nova

Se já houver contas em `sistaut/data/usuarios.json`, use uma conta existente. O cadastro em `POST /usuarios/signup` exige um JWT. Para iniciar uma base vazia, abra outro terminal em `sistaut` e execute uma única vez o comando abaixo. Ele gera uma senha aleatória para a conta fictícia local. Guarde a senha em privado e feche o terminal antes da apresentação.

```powershell
node -e "const fs=require('node:fs'); if(fs.existsSync('data/usuarios.json') || process.env.SISAUT_USERS_FILE) throw Error('Base já configurada'); const senha=require('node:crypto').randomBytes(18).toString('hex'); require('./lib/usuarios-store').cadastrar({nome:'Aluno',email:'aluno@example.invalid',hashSenha:require('bcrypt-nodejs').hashSync(senha)}).then(()=>console.log(senha))"
```

Use o e-mail `aluno@example.invalid` e a senha gerada no login. No Swagger, copie somente o valor de `res.token` para **Authorize**. O JWT vale 25 minutos. Para encerrar o acesso, envie o token a `POST /api/usuarios/logout` no Laravel ou a `POST /usuarios/logout` no SistAUT.

Os [guias anteriores](labs-reserva/docs/) registram a versão antiga do projeto. Para esta estrutura, siga as instruções deste README.
