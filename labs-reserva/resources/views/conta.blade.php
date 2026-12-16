@extends('layouts.app')

@section('title', 'Meu perfil - LabsReserva')

@section('content')
<section class="pagina-formulario pagina-conta">
    <div class="card form-card">
        <div class="cabecalho-formulario">
            <h1>Meu perfil</h1>
            <p>{{ session('sisaut_nome') }}</p>
        </div>

        <a href="{{ route('reservas') }}" class="botao botao-verde">Minhas reservas</a>
    </div>
</section>

@endsection
