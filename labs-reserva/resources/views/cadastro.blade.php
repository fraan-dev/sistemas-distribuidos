@extends('layouts.app')

@section('title', 'Criar conta - LabsReserva')

@section('content')
<div class="pagina-formulario">
    <div class="card form-card">
        <div class="cabecalho-formulario">
            <h1>Criar conta</h1>
        </div>

        @if ($errors->any())
            <div class="mensagem-erro" role="alert">
                <ul>
                    @foreach ($errors->all() as $erro)
                        <li>{{ $erro }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('cadastro.store') }}" method="POST">
            @csrf

            <label for="cadastro-nome">Nome</label>
            <input id="cadastro-nome" name="nome" autocomplete="name" value="{{ old('nome') }}" required>

            <label for="cadastro-email">E-mail</label>
            <input id="cadastro-email" name="email" type="email" autocomplete="email" value="{{ old('email') }}" required>

            <label for="cadastro-senha">Senha</label>
            <input id="cadastro-senha" name="senha" type="password" autocomplete="new-password" minlength="6" required>

            <label for="cadastro-confirmacao">Confirme a senha</label>
            <input id="cadastro-confirmacao" name="confirmarSenha" type="password" autocomplete="new-password" minlength="6" required>

            <div class="acoes-formulario">
                <a class="botao botao-cinza" href="{{ route('login') }}">Voltar para o login</a>
                <button class="botao botao-verde" type="submit">Cadastrar</button>
            </div>
        </form>
    </div>
</div>
@endsection
