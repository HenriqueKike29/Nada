document.querySelectorAll('[data-testemunhas]').forEach((formulario) => {
    const lista = formulario.querySelector('[data-testemunhas-lista]');
    const adicionar = formulario.querySelector('[data-adicionar-testemunha]');

    if (!lista || !adicionar) {
        return;
    }

    const criarLinha = () => {
        const linha = document.createElement('div');
        linha.className = 'testemunha-linha';
        linha.innerHTML = `
            <label class="testemunha-campo">
                Nome
                <input type="text" name="testemunha_nome[]" maxlength="255" autocomplete="off">
            </label>
            <label class="testemunha-campo">
                Contacto
                <input type="text" name="testemunha_contacto[]" inputmode="numeric" pattern="[0-9]{9}" minlength="9" maxlength="9" title="O numero deve conter 9 caracteres." autocomplete="tel">
            </label>
            <button class="btn-remover-testemunha" type="button" aria-label="Remover testemunha">Remover</button>
        `;
        return linha;
    };

    adicionar.addEventListener('click', () => lista.appendChild(criarLinha()));
    lista.addEventListener('input', (evento) => {
        if (evento.target.matches('[name="testemunha_contacto[]"]')) {
            evento.target.setCustomValidity('');
            if (evento.target.value !== '' && !/^[0-9]{9}$/.test(evento.target.value)) {
                evento.target.setCustomValidity('O numero deve conter 9 caracteres.');
            }
        }

        const linha = evento.target.closest('.testemunha-linha');
        if (!linha) {
            return;
        }

        const campos = linha.querySelectorAll('input');
        const preenchida = Array.from(campos).some((campo) => campo.value.trim() !== '');
        campos.forEach((campo) => {
            campo.required = preenchida;
        });
    });
    lista.addEventListener('click', (evento) => {
        if (evento.target.closest('.btn-remover-testemunha')) {
            evento.target.closest('.testemunha-linha').remove();
        }
    });
});
