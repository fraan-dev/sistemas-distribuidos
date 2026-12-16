@extends('layouts.app')

@section('title', 'Nova reserva - LabsReserva')

@section('content')
<section class="pagina-formulario pagina-nova-reserva">
    <div class="card form-card">
        <div class="cabecalho-formulario">
            <h1>Nova reserva</h1>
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

        <form action="{{ route('reservas.store') }}" method="POST">
            @csrf

            <label for="laboratorio_id">Laboratório</label>
            <select id="laboratorio_id" name="laboratorio_id" required>
                <option value="">Selecione um laboratório</option>
                @foreach ($laboratorios as $laboratorio)
                    <option value="{{ $laboratorio->id }}"
                        @selected((string) old('laboratorio_id', $laboratorioSelecionado) === (string) $laboratorio->id)>
                        {{ $laboratorio->nome }}{{ $laboratorio->localizacao ? ' · '.$laboratorio->localizacao : '' }}
                    </option>
                @endforeach
            </select>

            <label for="responsavel">Responsável</label>
            <input id="responsavel" name="responsavel" value="{{ old('responsavel') }}" maxlength="255" required>

            <label for="data">Data</label>
            <input id="data" name="data" type="date" value="{{ old('data') }}" required>

            <div class="linha-horarios">
                <div>
                    <label for="hora_inicio">Horário inicial</label>
                    <input id="hora_inicio" name="hora_inicio" type="time" value="{{ old('hora_inicio') }}" required>
                </div>
                <div>
                    <label for="hora_fim">Horário final</label>
                    <input id="hora_fim" name="hora_fim" type="time" value="{{ old('hora_fim') }}" required>
                </div>
            </div>

            <label for="finalidade">Finalidade</label>
            <textarea id="finalidade" name="finalidade">{{ old('finalidade') }}</textarea>

            <div class="acoes-formulario">
                <a href="{{ route('reservas') }}" class="botao botao-cinza">Cancelar</a>
                <button class="botao botao-verde" type="submit">Reservar</button>
            </div>
        </form>
    </div>
</section>
@endsection
