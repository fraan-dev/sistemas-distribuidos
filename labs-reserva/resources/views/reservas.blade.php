@extends('layouts.app')

@section('title', 'Reservas - LabsReserva')

@section('content')
<div class="pagina-reservas">
    <div class="cabecalho-reservas">
            <h1>Minhas reservas</h1>
        <a href="{{ route('reservas.nova') }}" class="botao botao-verde">Nova reserva</a>
    </div>

    @if (session('sucesso'))
        <div class="mensagem-sucesso" role="status">{{ session('sucesso') }}</div>
    @endif

    @if ($reservas->isNotEmpty())
        <table class="tabela-reservas" role="table" aria-label="Reservas cadastradas">
            <thead role="rowgroup">
                <tr role="row">
                    <th scope="col" role="columnheader">Laboratório</th>
                    <th scope="col" role="columnheader">Data</th>
                    <th scope="col" role="columnheader">Horário</th>
                    <th scope="col" role="columnheader">Responsável</th>
                    <th scope="col" role="columnheader">Finalidade</th>
                    <th scope="col" role="columnheader">Ações</th>
                </tr>
            </thead>
            <tbody role="rowgroup">
                @foreach ($reservas as $reserva)
                    <tr role="row">
                        <th scope="row" role="rowheader">
                            {{ $reserva->laboratorio->nome }}
                            <small>{{ $reserva->laboratorio->localizacao }}</small>
                        </th>
                        <td role="cell"><span class="rotulo-movel" aria-hidden="true">Data</span>{{ \Carbon\Carbon::parse($reserva->data)->format('d/m/Y') }}</td>
                        <td role="cell"><span class="rotulo-movel" aria-hidden="true">Horário</span>{{ substr($reserva->hora_inicio, 0, 5) }} até {{ substr($reserva->hora_fim, 0, 5) }}</td>
                        <td role="cell"><span class="rotulo-movel" aria-hidden="true">Responsável</span>{{ $reserva->responsavel }}</td>
                        <td role="cell"><span class="rotulo-movel" aria-hidden="true">Finalidade</span>{{ $reserva->finalidade ?? 'Não informada' }}</td>
                        <td role="cell">
                            <div class="acoes-reserva">
                                <a href="{{ route('reservas.editar', $reserva) }}" class="botao botao-cinza">Editar</a>
                                <form action="{{ route('reservas.excluir', $reserva) }}" method="POST"
                                      onsubmit="return confirm('Tem certeza que deseja excluir esta reserva?');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="botao botao-perigo" type="submit">Excluir</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p class="total-reservas">Total de reservas: {{ $reservas->count() }}</p>
    @else
        <div class="card">
            <h2>Nenhuma reserva cadastrada</h2>
        </div>
    @endif
</div>
@endsection
