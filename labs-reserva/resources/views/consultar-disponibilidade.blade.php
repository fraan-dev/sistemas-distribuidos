@extends('layouts.app')

@section('title', 'Horários - LabsReserva')

@section('content')
<section class="pagina-formulario pagina-consulta">
    <div class="card form-card">
        <div class="cabecalho-formulario">
            <h1>Consultar disponibilidade</h1>
        </div>

        @if ($laboratorios->isEmpty())
            <p>Nenhum laboratório cadastrado.</p>
        @else
            <p id="disponibilidade-erro" class="mensagem-erro" role="alert" hidden></p>
            <form id="disponibilidade-consulta" data-login="{{ route('login', [], false) }}">
                <label for="disponibilidade-laboratorio">Laboratório</label>
                <select id="disponibilidade-laboratorio" name="laboratorio" required>
                    <option value="">Selecione um laboratório</option>
                    @foreach ($laboratorios as $laboratorio)
                        <option value="{{ route('disponibilidade.web', $laboratorio, false) }}">{{ $laboratorio->nome }}</option>
                    @endforeach
                </select>

                <label for="disponibilidade-data">Data</label>
                <input id="disponibilidade-data" name="data" type="date" required>

                <div class="linha-horarios">
                    <div>
                        <label for="disponibilidade-inicio">Horário inicial</label>
                        <input id="disponibilidade-inicio" name="hora_inicio" type="time" required>
                    </div>
                    <div>
                        <label for="disponibilidade-fim">Horário final</label>
                        <input id="disponibilidade-fim" name="hora_fim" type="time" required>
                    </div>
                </div>

                <div class="acoes-formulario">
                    <button class="botao botao-verde" type="submit">Consultar</button>
                </div>
            </form>

            <div role="status">
                <p id="disponibilidade-resultado" hidden></p>
            </div>
        @endif
    </div>
</section>

<script src="{{ asset('js/consultar-disponibilidade.js') }}" defer></script>
@endsection
