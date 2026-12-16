@extends('layouts.app')

@section('title', 'Laboratórios - LabsReserva')

@section('content')
<section class="pagina-laboratorios" aria-labelledby="titulo-laboratorios">
    <h1 class="cabecalho-laboratorios" id="titulo-laboratorios">Laboratórios</h1>

    <div class="grid-laboratorios">
        @forelse ($laboratorios as $laboratorio)
            <article class="card-laboratorio">
                <img
                    class="foto-laboratorio"
                    src="{{ asset('imgs/img-laboratorio.jpg') }}"
                    alt="Foto do {{ $laboratorio->nome }}"
                >

                <div class="conteudo-laboratorio">
                    <h2>{{ $laboratorio->nome }}</h2>
                    <p>{{ $laboratorio->localizacao }}</p>

                    @if ($laboratorio->capacidade)
                        <p><strong>Capacidade:</strong> {{ $laboratorio->capacidade }} pessoas</p>
                    @endif

                </div>
            </article>
        @empty
            <div class="card">
                <p>Nenhum laboratório cadastrado.</p>
            </div>
        @endforelse
    </div>
</section>
@endsection
