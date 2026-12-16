module.exports = app => {
    const dataValida = data => {
        if (typeof data !== 'string' || data.length !== 10 ||
            !/^\d{4}-\d{2}-\d{2}$/.test(data) || data.startsWith('0000')) {
            return false
        }

        const instante = new Date(data + 'T00:00:00Z')

        return !Number.isNaN(instante.getTime()) &&
            instante.toISOString().slice(0, 10) === data
    }

    const normalizarHora = hora => {
        if (typeof hora !== 'string' || ![5, 8].includes(hora.length) ||
            !/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/.test(hora)) {
            return null
        }

        return hora.length === 5 ? hora + ':00' : hora
    }

    const disponibilidade = (req, res) => {
        console.log('disponibilidade')

        const laboratorio = Number(req.params.laboratorio)
        const { data, hora_inicio, hora_fim, reservas } = req.body ?? {}

        if (!Number.isSafeInteger(laboratorio) || laboratorio <= 0 ||
            String(laboratorio) !== req.params.laboratorio) {
            return res.status(422).json({
                erro: 'Informe um identificador de laboratório válido.'
            })
        }

        const inicio = normalizarHora(hora_inicio)
        const fim = normalizarHora(hora_fim)

        if (!dataValida(data) || !inicio || !fim ||
            hora_inicio.length !== 5 || hora_fim.length !== 5 ||
            inicio >= fim || !Array.isArray(reservas)) {
            return res.status(422).json({
                erro: 'Informe uma data, um intervalo e uma lista de reservas válidos.'
            })
        }

        let disponivel = true

        // Horários consecutivos não geram conflito.
        for (const reserva of reservas) {
            const inicioReserva = normalizarHora(reserva?.hora_inicio)
            const fimReserva = normalizarHora(reserva?.hora_fim)

            if (!inicioReserva || !fimReserva || inicioReserva >= fimReserva) {
                return res.status(422).json({
                    erro: 'A lista contém um intervalo de reserva inválido.'
                })
            }

            if (inicio < fimReserva && fim > inicioReserva) {
                disponivel = false
            }
        }

        console.log('Laboratório:', laboratorio)
        console.log('Disponível:', disponivel)

        return res.json({
            laboratorio_id: laboratorio,
            data,
            hora_inicio,
            hora_fim,
            disponivel
        })
    }

    return { disponibilidade }
}
