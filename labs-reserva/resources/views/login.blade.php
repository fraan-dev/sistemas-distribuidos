@extends('layouts.app')

@section('title', 'Entrar - LabsReserva')

@section('content')
<section class="pagina-formulario">
    <div class="card form-card">
        <div class="cabecalho-formulario">
            <h1>Entrar</h1>
        </div>

        @if (session('sucesso'))
            <p class="mensagem-sucesso" role="status">{{ session('sucesso') }}</p>
        @endif

        @if (session('falha_autenticacao'))
            <p class="mensagem-erro" role="alert">{{ session('falha_autenticacao') }}</p>
        @endif

        @if ($errors->any())
            <div class="mensagem-erro" role="alert">
                <ul>
                    @foreach ($errors->all() as $erro)
                        <li>{{ $erro }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('login.store') }}" method="POST">
            @csrf
            <label for="login-email">E-mail</label>
            <input id="login-email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required>

            <label for="login-senha">Senha</label>
            <input id="login-senha" name="senha" type="password" autocomplete="current-password" required>

            <div class="acoes-formulario">
                <a class="botao botao-cinza" href="{{ route('cadastro') }}">Criar conta</a>
                <button class="botao botao-verde" type="submit">Entrar</button>
            </div>
        </form>
    </div>
</section>
@endsection
