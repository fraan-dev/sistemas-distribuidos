const consulta = document.getElementById('disponibilidade-consulta');
const erro = document.getElementById('disponibilidade-erro');
const resultado = document.getElementById('disponibilidade-resultado');

function mostrarErro(mensagem) {
    erro.textContent = mensagem;
    erro.hidden = mensagem === '';
}

consulta?.addEventListener('input', () => {
    resultado.hidden = true;
    mostrarErro('');
});

consulta?.addEventListener('submit', async (evento) => {
    evento.preventDefault();
    mostrarErro('');
    resultado.hidden = true;

    const campos = new FormData(consulta);
    const { laboratorio, data, hora_inicio, hora_fim } = Object.fromEntries(campos);
    if (hora_fim <= hora_inicio) {
        mostrarErro('O horário final deve ser posterior ao horário inicial.');
        consulta.elements.hora_fim.focus();
        return;
    }

    const url = new URL(laboratorio, window.location.href);
    url.search = new URLSearchParams({ data, hora_inicio, hora_fim });
    const botao = consulta.querySelector('button[type="submit"]');
    botao.disabled = true;
    botao.textContent = 'Consultando…';

    try {
        const resposta = await fetch(url, { headers: { Accept: 'application/json' } });
        if (resposta.status === 401) {
            window.location.assign(consulta.dataset.login);
            return;
        }

        const dados = await resposta.json();
        const atuais = new FormData(consulta);
        if (Array.from(campos).some(([campo, valor]) => atuais.get(campo) !== valor)) {
            return;
        }
        if (!resposta.ok || typeof dados.disponivel !== 'boolean') {
            mostrarErro(dados.erro || dados.message || 'Não foi possível consultar o horário.');
            return;
        }

        resultado.textContent = dados.disponivel ? 'Horário disponível.' : 'Horário ocupado.';
        resultado.className = dados.disponivel ? 'mensagem-sucesso' : 'mensagem-erro';
        resultado.hidden = false;
    } catch {
        mostrarErro('Não foi possível conectar ao serviço. Tente novamente.');
    } finally {
        botao.disabled = false;
        botao.textContent = 'Consultar';
    }
});

document.getElementById('token-copiar')?.addEventListener('click', async () => {
    const token = document.getElementById('conta-token');
    const status = document.getElementById('token-copia-status');
    if (navigator.clipboard?.writeText) {
        try {
            await navigator.clipboard.writeText(token.value);
            status.textContent = 'Token copiado.';
            return;
        } catch {
            // A seleção também funciona quando a aplicação é acessada por HTTP.
        }
    }

    token.focus();
    token.select();
    status.textContent = document.execCommand?.('copy')
        ? 'Token copiado.'
        : 'Token selecionado. Use o comando de copiar do seu dispositivo.';
});
