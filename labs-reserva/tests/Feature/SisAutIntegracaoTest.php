<?php

use App\Http\Middleware\AutenticarSisAut;
use App\Models\Laboratorio;
use App\Models\Reserva;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

const SISAUT_TESTE_URL = 'http://sistaut.test/usuarios/autenticacao';
const SISAUT_TESTE_LOGIN = 'http://sistaut.test/usuarios/signin';
const SISAUT_TESTE_TOKEN = 'token-de-teste';
const SISAUT_TESTE_DATA = '2027-01-15';

beforeEach(function () {
    config(['services.sistaut.url' => 'http://sistaut.test']);
    Http::preventStrayRequests();
});

function dadosReservaSisAut(Laboratorio $laboratorio): array
{
    return [
        'laboratorio_id' => $laboratorio->id,
        'responsavel' => 'Responsável de teste',
        'data' => SISAUT_TESTE_DATA,
        'hora_inicio' => '10:00:00',
        'hora_fim' => '11:00:00',
    ];
}

function urlDisponibilidadeSisAut(Laboratorio $laboratorio, string $inicio = '10:00', string $fim = '11:00'): string
{
    $filtros = http_build_query([
        'data' => SISAUT_TESTE_DATA,
        'hora_inicio' => $inicio,
        'hora_fim' => $fim,
    ]);

    return "/api/laboratorios/{$laboratorio->id}/disponibilidade?{$filtros}";
}

function fakeSisAutValido(): void
{
    Http::fake([
        SISAUT_TESTE_URL => Http::response(['idusuario' => 'usuario-de-teste']),
    ]);
}

function fakeSisAutLogin(): void
{
    Http::fake([
        SISAUT_TESTE_LOGIN => Http::response([
            'msg' => 'Autenticação realizada com sucesso.',
            'msg_erro' => '',
            'num_erro' => 0,
            'res' => ['idusuario' => 'usuario-de-teste', 'email' => 'aluna@example.invalid', 'token' => SISAUT_TESTE_TOKEN],
        ]),
    ]);
}

it('retorna à página protegida depois de autenticar a sessão web', function () {
    fakeSisAutLogin();
    $csrf = 'csrf-do-formulario-carregado';
    $this->withSession(['_token' => $csrf]);
    $idOriginal = $this->app['session']->getId();
    $laboratorio = Laboratorio::create(['nome' => 'Laboratório A']);
    $destino = route('reservas.nova', ['laboratorio' => $laboratorio->id], false);

    $this->withCredentials()
        ->withCookie(config('session.cookie'), $idOriginal);
    $this->get($destino.'&next=https://example.invalid')->assertRedirect(route('login'));
    $this->post('/login', [
            'email' => 'aluna@example.invalid',
            'senha' => 'senha-de-teste',
            'next' => 'https://example.invalid',
        ])
        ->assertRedirect($destino)
        ->assertSessionHas(AutenticarSisAut::TOKEN_SESSAO, SISAUT_TESTE_TOKEN)
        ->assertSessionHas(AutenticarSisAut::NOME_SESSAO, 'aluna@example.invalid');

    expect($this->app['session']->getId())->not->toBe($idOriginal);
    expect($this->app['session']->token())->not->toBe($csrf);
});

it('devolve o Bearer da API sem autenticar a sessão web', function () {
    fakeSisAutLogin();

    $this->postJson('http://localhost/api/usuarios/signin', [
        'email' => 'aluna@example.invalid',
        'senha' => 'senha-de-teste',
    ], ['Origin' => 'http://outro-grupo.example.invalid'])
        ->assertOk()
        ->assertJsonPath('res.token', SISAUT_TESTE_TOKEN)
        ->assertSessionMissing(AutenticarSisAut::TOKEN_SESSAO);
});

it('permite consultar com a sessão sem exibir o token no perfil', function () {
    $laboratorio = Laboratorio::create(['nome' => 'Laboratório A']);
    Http::fake([
        SISAUT_TESTE_URL => Http::response(['idusuario' => 'usuario-de-teste']),
        "http://sistaut.test/laboratorios/{$laboratorio->id}/disponibilidade" => Http::response(['disponivel' => true]),
    ]);
    $this->withSession([
        AutenticarSisAut::TOKEN_SESSAO => SISAUT_TESTE_TOKEN,
        AutenticarSisAut::NOME_SESSAO => 'Aluna Teste',
    ]);

    $this->get('/consultar-disponibilidade')->assertOk()->assertSee('Laboratório A')->assertDontSee(SISAUT_TESTE_TOKEN);
    $this->get('/conta')->assertOk()->assertSee('Aluna Teste')->assertDontSee(SISAUT_TESTE_TOKEN);
    $filtros = http_build_query(['data' => SISAUT_TESTE_DATA, 'hora_inicio' => '10:00', 'hora_fim' => '11:00']);
    $this->getJson("/consultar-disponibilidade/{$laboratorio->id}?{$filtros}")
        ->assertOk()->assertJsonPath('disponivel', true);
    Http::assertSent(fn (Request $request) => $request->method() === 'POST'
        && $request->hasHeader('Authorization', 'Bearer '.SISAUT_TESTE_TOKEN));
});

it('restringe a listagem e a alteração de reservas ao titular na web e na API', function () {
    $laboratorio = Laboratorio::create(['nome' => 'Laboratório A']);
    $dados = dadosReservaSisAut($laboratorio);
    $reservaA = Reserva::create([...$dados, 'responsavel' => 'Pessoa A', 'sisaut_usuario_id' => 'usuario-a']);
    $reservaB = Reserva::create([...$dados, 'responsavel' => 'Pessoa B', 'sisaut_usuario_id' => 'usuario-b']);
    $legada = Reserva::create([...$dados, 'responsavel' => 'Registro anterior']);
    Http::fake([
        SISAUT_TESTE_URL => function (Request $request) {
            $usuario = $request->hasHeader('Authorization', 'Bearer token-a') ? 'usuario-a' : 'usuario-b';

            return Http::response(['idusuario' => $usuario]);
        },
    ]);

    $this->get('/reservas')->assertRedirect(route('login'));
    $this->getJson('/api/reservas')->assertUnauthorized();

    foreach ([['token-a', $reservaA, $reservaB], ['token-b', $reservaB, $reservaA]] as [$token, $propria, $alheia]) {
        $headers = ['Authorization' => 'Bearer '.$token];
        $this->getJson('/api/reservas', $headers)->assertOk()->assertJsonCount(1)->assertJsonPath('0.id', $propria->id);
        $this->putJson("/api/reservas/{$alheia->id}", $dados, $headers)->assertNotFound();
        $this->deleteJson("/api/reservas/{$alheia->id}", [], $headers)->assertNotFound();
        $this->deleteJson("/api/reservas/{$legada->id}", [], $headers)->assertNotFound();

        $this->withSession([AutenticarSisAut::TOKEN_SESSAO => $token]);
        $this->get('/reservas')->assertOk()->assertSee($propria->responsavel)
            ->assertDontSee($alheia->responsavel)->assertDontSee($legada->responsavel);
        $this->get("/reservas/{$propria->id}/editar")->assertOk();
        $this->get("/reservas/{$alheia->id}/editar")->assertNotFound();
        $this->put("/reservas/{$alheia->id}", $dados)->assertNotFound();
        $this->delete("/reservas/{$alheia->id}")->assertNotFound();
    }
    $this->assertDatabaseCount('reservas', 3);
});

it('encerra a sessão e volta a exigir login nas páginas protegidas', function () {
    Http::fake();
    $this->withSession([
        AutenticarSisAut::TOKEN_SESSAO => SISAUT_TESTE_TOKEN,
        AutenticarSisAut::NOME_SESSAO => 'Aluna Teste',
    ]);
    $this->post('/logout')->assertRedirect(route('login'))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('sucesso', 'Sessão encerrada.')
        ->assertSessionMissing(AutenticarSisAut::TOKEN_SESSAO)
        ->assertSessionMissing(AutenticarSisAut::NOME_SESSAO);
    $this->get('/conta')->assertRedirect(route('login'));
    Http::assertNothingSent();
});

it('não oferece revogação de JWT pela API', function () {
    Http::fake();
    $this->postJson('/api/usuarios/logout', [], ['Authorization' => 'Bearer '.SISAUT_TESTE_TOKEN])
        ->assertNotFound();
    Http::assertNothingSent();
});

it('remove da sessão um token recusado pelo Express', function () {
    Http::fake([SISAUT_TESTE_URL => Http::response(['msg_erro' => 'Token recusado.'], 401)]);
    $this->withSession([
        AutenticarSisAut::TOKEN_SESSAO => SISAUT_TESTE_TOKEN,
        AutenticarSisAut::NOME_SESSAO => 'Aluna Teste',
    ]);
    $this->get('/consultar-disponibilidade')->assertRedirect(route('login'))
        ->assertSessionMissing(AutenticarSisAut::TOKEN_SESSAO)
        ->assertSessionMissing(AutenticarSisAut::NOME_SESSAO);
});

it('consulta disponibilidade com Bearer e respeita a sobreposição de horários', function () {
    $laboratorio = Laboratorio::create(['nome' => 'Laboratório A']);
    Reserva::create(dadosReservaSisAut($laboratorio));
    $urlExpress = "http://sistaut.test/laboratorios/{$laboratorio->id}/disponibilidade";
    Http::fake([
        SISAUT_TESTE_URL => Http::response(['idusuario' => 'usuario-de-teste']),
        $urlExpress => Http::sequence()
            ->push(['disponivel' => false])
            ->push(['disponivel' => true]),
    ]);
    $headers = ['Authorization' => 'Bearer '.SISAUT_TESTE_TOKEN];

    $this->getJson(urlDisponibilidadeSisAut($laboratorio, '10:30', '11:30'), $headers)
        ->assertOk()
        ->assertHeader('X-Sisaut-Status', 'token-validated')
        ->assertJsonPath('laboratorio_id', $laboratorio->id)
        ->assertJsonPath('data', SISAUT_TESTE_DATA)
        ->assertJsonPath('hora_inicio', '10:30')
        ->assertJsonPath('hora_fim', '11:30')
        ->assertJsonPath('disponivel', false);

    $this->getJson(urlDisponibilidadeSisAut($laboratorio, '11:00', '12:00'), $headers)
        ->assertOk()
        ->assertJsonPath('disponivel', true);

    Http::assertSent(function (Request $request) {
        return $request->method() === 'GET'
            && $request->url() === SISAUT_TESTE_URL
            && $request->hasHeader('Authorization', 'Bearer '.SISAUT_TESTE_TOKEN)
            && $request->hasHeader('Accept', 'application/json');
    });
    Http::assertSent(function (Request $request) use ($urlExpress) {
        return $request->method() === 'POST'
            && $request->url() === $urlExpress
            && $request->hasHeader('Authorization', 'Bearer '.SISAUT_TESTE_TOKEN)
            && $request->data() === [
                'data' => SISAUT_TESTE_DATA,
                'hora_inicio' => '10:30',
                'hora_fim' => '11:30',
                'reservas' => [['hora_inicio' => '10:00:00', 'hora_fim' => '11:00:00']],
            ];
    });
    Http::assertSentCount(4);
});

it('usa a decisão do Express sem recalcular a disponibilidade no Laravel', function () {
    $laboratorio = Laboratorio::create(['nome' => 'Laboratório A']);
    Http::fake([
        SISAUT_TESTE_URL => Http::response(['idusuario' => 'usuario-de-teste']),
        "http://sistaut.test/laboratorios/{$laboratorio->id}/disponibilidade" => Http::response(['disponivel' => false]),
    ]);

    $this->getJson(urlDisponibilidadeSisAut($laboratorio), ['Authorization' => 'Bearer '.SISAUT_TESTE_TOKEN])
        ->assertOk()
        ->assertJsonPath('disponivel', false);
});

it('permite criar conta antes do login sem criar usuário no SQLite', function () {
    $url = 'http://sistaut.test/usuarios/signup';
    Http::fake([$url => Http::response(['num_erro' => 0, 'res' => ['idusuario' => 'aluno-a']], 201)]);
    $this->get('/login')->assertOk()->assertSee(route('cadastro'));
    $this->get('/cadastro')->assertOk()->assertSee(route('cadastro.store'));
    $dados = ['nome' => 'Aluno A', 'email' => 'a@example.invalid', 'senha' => 'Teste123', 'confirmarSenha' => 'Teste123'];
    $this->post('/cadastro', $dados)->assertRedirect(route('login'))
        ->assertSessionHas('sucesso', 'Cadastro realizado com sucesso.')
        ->assertSessionMissing(AutenticarSisAut::TOKEN_SESSAO);
    Http::assertSent(fn (Request $request) => $request->url() === $url
        && $request->method() === 'POST' && ! $request->hasHeader('Authorization')
        && $request->data() === $dados);
    $this->assertDatabaseCount('users', 0);
});

it('informa e-mail duplicado sem guardar as senhas na sessão', function () {
    Http::fake(['http://sistaut.test/usuarios/signup' => Http::response(['num_erro' => 1], 409)]);
    $this->from('/cadastro')->post('/cadastro', [
        'nome' => 'Aluno A', 'email' => 'a@example.invalid', 'senha' => 'Teste123', 'confirmarSenha' => 'Teste123',
    ])->assertRedirect('/cadastro')->assertSessionHasErrors(['cadastro' => 'E-mail já cadastrado.'])
        ->assertSessionMissing('_old_input.senha')->assertSessionMissing('_old_input.confirmarSenha');
});

it('rejeita senhas diferentes antes de chamar o SistAUT', function () {
    Http::fake();
    $this->from('/cadastro')->post('/cadastro', [
        'nome' => 'Aluno A', 'email' => 'a@example.invalid', 'senha' => 'Teste123', 'confirmarSenha' => 'Teste456',
    ])->assertSessionHasErrors('senha')->assertSessionMissing('_old_input.senha')
        ->assertSessionMissing('_old_input.confirmarSenha');
    Http::assertNothingSent();
});

it('rejeita consulta sem Bearer sem acionar o SisAut', function () {
    Http::fake();
    $laboratorio = Laboratorio::create(['nome' => 'Laboratório A']);

    $this->getJson(urlDisponibilidadeSisAut($laboratorio))->assertUnauthorized();

    Http::assertNothingSent();
});

it('rejeita consulta quando o SisAut recusa o token', function () {
    Http::fake([
        SISAUT_TESTE_URL => Http::response(['msg_erro' => 'Token recusado.'], 401),
    ]);
    $laboratorio = Laboratorio::create(['nome' => 'Laboratório A']);

    $this->getJson(urlDisponibilidadeSisAut($laboratorio), ['Authorization' => 'Bearer token-invalido'])
        ->assertUnauthorized();

    Http::assertSentCount(1);
});

it('retorna 503 na consulta quando o SisAut está indisponível', function () {
    Http::fake([SISAUT_TESTE_URL => Http::failedConnection()]);
    $laboratorio = Laboratorio::create(['nome' => 'Laboratório A']);

    $this->getJson(urlDisponibilidadeSisAut($laboratorio), ['Authorization' => 'Bearer '.SISAUT_TESTE_TOKEN])
        ->assertServiceUnavailable();
});

it('rejeita resposta de autenticação bem-sucedida sem identificador de usuário', function () {
    Http::fake([SISAUT_TESTE_URL => Http::response(['res' => []])]);
    $laboratorio = Laboratorio::create(['nome' => 'Laboratório A']);

    $this->getJson(urlDisponibilidadeSisAut($laboratorio), ['Authorization' => 'Bearer '.SISAUT_TESTE_TOKEN])
        ->assertStatus(502);
});

it('bloqueia alterações de reservas na API quando falta Bearer', function (string $metodo) {
    Http::fake();
    $laboratorio = Laboratorio::create(['nome' => 'Laboratório A']);
    $dados = dadosReservaSisAut($laboratorio);
    $reserva = Reserva::create($dados);
    $url = $metodo === 'POST' ? '/api/reservas' : "/api/reservas/{$reserva->id}";
    $dados['responsavel'] = 'Alteração sem autenticação';
    $dados['hora_inicio'] = '13:00:00';
    $dados['hora_fim'] = '14:00:00';

    $this->json($metodo, $url, $dados)->assertUnauthorized();

    Http::assertNothingSent();
    $this->assertDatabaseCount('reservas', 1);
    $this->assertDatabaseHas('reservas', ['id' => $reserva->id, 'responsavel' => $reserva->responsavel]);
})->with(['POST', 'PUT', 'DELETE']);

it('impede criar reserva na API quando o SisAut recusa o Bearer', function () {
    Http::fake([
        SISAUT_TESTE_URL => Http::response(['msg_erro' => 'Token recusado.'], 401),
    ]);
    $laboratorio = Laboratorio::create(['nome' => 'Laboratório A']);

    $this->postJson('/api/reservas', dadosReservaSisAut($laboratorio), ['Authorization' => 'Bearer token-invalido'])
        ->assertUnauthorized();

    Http::assertSentCount(1);
    $this->assertDatabaseCount('reservas', 0);
});

it('não aceita na API uma sessão web como substituta do Bearer', function () {
    Http::fake();
    $laboratorio = Laboratorio::create(['nome' => 'Laboratório A']);
    $this->withSession([AutenticarSisAut::TOKEN_SESSAO => SISAUT_TESTE_TOKEN]);
    $idSessao = $this->app['session']->getId();

    $this->withCredentials()
        ->withCookie(config('session.cookie'), $idSessao)
        ->postJson('/api/reservas', dadosReservaSisAut($laboratorio))
        ->assertUnauthorized();

    Http::assertNothingSent();
    $this->assertDatabaseCount('reservas', 0);
});

it('cria uma reserva web com sessão e CSRF válido', function () {
    fakeSisAutValido();
    $this->app->bind(PreventRequestForgery::class, function ($app) {
        return new class($app, $app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        };
    });

    $laboratorio = Laboratorio::create(['nome' => 'Laboratório A']);
    $csrf = 'csrf-do-formulario-carregado';
    $this->withSession(['_token' => $csrf, AutenticarSisAut::TOKEN_SESSAO => SISAUT_TESTE_TOKEN]);
    $idSessao = $this->app['session']->getId();
    $this->withCredentials()->withCookie(config('session.cookie'), $idSessao);

    $this->postJson('/reservas', dadosReservaSisAut($laboratorio))
        ->assertStatus(419);
    Http::assertNothingSent();

    $this->postJson('/reservas', dadosReservaSisAut($laboratorio), ['X-CSRF-TOKEN' => $csrf])
        ->assertCreated()
        ->assertHeader('X-Sisaut-Status', 'token-validated');

    Http::assertSent(function (Request $request) {
        return $request->url() === SISAUT_TESTE_URL
            && $request->hasHeader('Authorization', 'Bearer '.SISAUT_TESTE_TOKEN);
    });
    $this->assertDatabaseCount('reservas', 1);
});

it('mantém o CRUD autenticado e bloqueia conflitos de horário', function () {
    fakeSisAutValido();
    $laboratorio = Laboratorio::create(['nome' => 'Laboratório A']);
    $dados = dadosReservaSisAut($laboratorio);
    $headers = ['Authorization' => 'Bearer '.SISAUT_TESTE_TOKEN];

    $criada = $this->postJson('/api/reservas', $dados, $headers)
        ->assertCreated()
        ->assertJsonPath('reserva.laboratorio_id', $laboratorio->id);
    $id = $criada->json('reserva.id');
    $this->assertDatabaseHas('reservas', ['id' => $id, 'sisaut_usuario_id' => 'usuario-de-teste']);

    $this->postJson('/api/reservas', $dados, $headers)
        ->assertUnprocessable();
    $this->assertDatabaseCount('reservas', 1);

    $dados['responsavel'] = 'Responsável atualizado';
    $this->putJson("/api/reservas/{$id}", $dados, $headers)
        ->assertOk()
        ->assertJsonPath('reserva.responsavel', 'Responsável atualizado');
    $this->assertDatabaseHas('reservas', ['id' => $id, 'responsavel' => $dados['responsavel']]);

    $this->deleteJson("/api/reservas/{$id}", [], $headers)->assertOk();
    $this->assertDatabaseMissing('reservas', ['id' => $id]);
    Http::assertSentCount(4);
});

it('carrega a documentação e os recursos do Swagger sem consultar o SistAUT', function () {
    Http::fake();
    $this->get('/api-docs')->assertOk()
        ->assertSee(asset('swagger/swagger-ui.css'))
        ->assertSee(asset('swagger/swagger-ui-bundle.js'))
        ->assertSee('/api/docs');
    $this->get('/api/docs')->assertOk()->assertHeader('Content-Type', 'application/json');
    $paths = json_decode(file_get_contents(public_path('openapi.json')), true, flags: JSON_THROW_ON_ERROR)['paths'];
    expect($paths)->toHaveKey('/api/laboratorios/{laboratorio}/disponibilidade')
        ->not->toHaveKey('/api/usuarios/logout');
    Http::assertNothingSent();
});
