<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>@yield('title', 'LabsReserva')</title>

    <link rel="stylesheet" href="{{ asset('css/app.css') }}">

    @stack('styles')

</head>


<body>


<header class="topo">

    <div class="topo-conteudo">

        <a class="marca" href="{{ route('home') }}">Reserva de laboratórios</a>
        <nav aria-label="Menu principal">

            <a href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif>
                Início
            </a>

            <a href="{{ route('laboratorios') }}" @if (request()->routeIs('laboratorios')) aria-current="page" @endif>
                Laboratórios
            </a>

            <a href="{{ route('consultar-disponibilidade') }}" @if (request()->routeIs('consultar-disponibilidade')) aria-current="page" @endif>
                Consultar disponibilidade
            </a>

            @if (session('sisaut_nome') && session('sisaut_token'))
                <details class="menu-perfil">
                    <summary>{{ session('sisaut_nome') }}</summary>
                    <div class="menu-perfil-opcoes">
                        <a href="{{ route('conta') }}">Meu perfil</a>
                        <a href="{{ route('reservas') }}">Minhas reservas</a>
                        <a href="{{ route('cadastro') }}">Cadastrar usuário</a>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit">Sair</button>
                        </form>
                    </div>
                </details>
            @else
                <a href="{{ route('login') }}" @if (request()->routeIs('login')) aria-current="page" @endif>Entrar</a>
            @endif
        </nav>

    </div>

</header>


<main>

    @if (session('login_sucesso'))
        <p class="mensagem-sucesso" role="status">{{ session('login_sucesso') }}</p>
    @endif
    @if (request()->routeIs('conta') && session('sucesso'))
        <p class="mensagem-sucesso" role="status">{{ session('sucesso') }}</p>
    @endif

    @if (request()->attributes->has(\App\Http\Middleware\AutenticarSisAut::USUARIO_AUTENTICADO)
        && (session('login_sucesso') || (request()->routeIs('reservas') && session('sucesso'))))
        <p class="mensagem-sucesso" role="status">Token válido.</p>
    @endif

    @yield('content')

</main>


<footer>

    LabsReserva • Sistema acadêmico para reserva de laboratórios

</footer>


</body>

</html>
