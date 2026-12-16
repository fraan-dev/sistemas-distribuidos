@extends('layouts.app')

@section('title', 'Criar conta - LabsReserva')

@section('content')
<div class="pagina-formulario">
    <div class="card form-card">
        <div class="cabecalho-formulario">
            <h1>Criar conta</h1>
        </div>

        <p class="mensagem-erro" role="status">O cadastro de novos usuários não está disponível nesta versão do SistAUT.</p>

        <form>
            <label for="cadastro-nome">Nome</label>
            <input id="cadastro-nome" name="nome" autocomplete="name" disabled>

            <label for="cadastro-email">E-mail</label>
            <input id="cadastro-email" name="email" type="email" autocomplete="email" disabled>

            <label for="cadastro-senha">Senha</label>
            <input id="cadastro-senha" name="senha" type="password" autocomplete="new-password" minlength="6" disabled>

            <label for="cadastro-confirmacao">Confirme a senha</label>
            <input id="cadastro-confirmacao" name="confirmarSenha" type="password" autocomplete="new-password" minlength="6" disabled>

            <div class="acoes-formulario">
                <a class="botao botao-cinza" href="{{ route('login') }}">Voltar para o login</a>
                <button class="botao botao-verde" type="button" disabled>Cadastrar</button>
            </div>
        </form>
    </div>
</div>
@endsection
