@extends('layouts.app')

@section('title', 'Início - LabsReserva')

@section('content')
<section class="hero">
    <div class="hero-conteudo">
        <h1>Reserve seu laboratório</h1>
        <p>Consulte os horários disponíveis e faça sua reserva.</p>

        <div class="hero-acoes">
            <a href="{{ route('consultar-disponibilidade') }}" class="botao botao-verde">
                Consultar disponibilidade
            </a>
        </div>
    </div>

    <img
        class="hero-foto"
        src="{{ asset('imgs/img-laboratorio.jpg') }}"
        alt="Bancadas com computadores no laboratório"
    >
</section>
@endsection
