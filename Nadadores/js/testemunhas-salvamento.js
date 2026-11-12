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
                <input type="text" name="testemunha_contacto[]" inputmode="numeric" pattern="[0-9]{9}" minlength="9" maxlength="9" title="O contacto deve conter exatamente 9 algarismos." autocomplete="tel">
            </label>
            <button class="btn-remover-testemunha" type="button" aria-label="Remover testemunha">Remover</button>
        `;
        return linha;
    };

    const atualizarLinhas = () => {
        const linhas = Array.from(lista.querySelectorAll('.testemunha-linha'));
        const pares = new Map();

        linhas.forEach((linha) => {
            const nome = linha.querySelector('[name="testemunha_nome[]"]');
            const contacto = linha.querySelector('[name="testemunha_contacto[]"]');
            const preenchida = nome.value.trim() !== '' || contacto.value.trim() !== '';
            nome.required = preenchida;
            contacto.required = preenchida;
            contacto.setCustomValidity(
                contacto.value !== '' && !/^[0-9]{9}$/.test(contacto.value)
                    ? 'O contacto deve conter exatamente 9 algarismos.'
                    : ''
            );

            if (nome.value.trim() !== '' && /^[0-9]{9}$/.test(contacto.value.trim())) {
                const nomeNormalizado = nome.value.trim().replace(/\s+/g, ' ').normalize('NFC').toLocaleLowerCase();
                const chave = `${nomeNormalizado}\0${contacto.value.trim()}`;
                pares.set(chave, (pares.get(chave) || 0) + 1);
            }
        });

        linhas.forEach((linha) => {
            const nome = linha.querySelector('[name="testemunha_nome[]"]');
            const contacto = linha.querySelector('[name="testemunha_contacto[]"]');
            if (nome.value.trim() === '' || !/^[0-9]{9}$/.test(contacto.value.trim())) {
                return;
            }
            const nomeNormalizado = nome.value.trim().replace(/\s+/g, ' ').normalize('NFC').toLocaleLowerCase();
            const chave = `${nomeNormalizado}\0${contacto.value.trim()}`;
            if (pares.get(chave) > 1) {
                contacto.setCustomValidity('Esta testemunha já foi adicionada neste salvamento.');
            }
        });
    };

    adicionar.addEventListener('click', () => {
        lista.appendChild(criarLinha());
        atualizarLinhas();
    });

    lista.addEventListener('input', atualizarLinhas);
    lista.addEventListener('change', atualizarLinhas);
    lista.addEventListener('click', (evento) => {
        if (evento.target.closest('.btn-remover-testemunha')) {
            evento.target.closest('.testemunha-linha').remove();
            atualizarLinhas();
        }
    });

    lista.querySelectorAll('.testemunha-linha').forEach((linha) => {
        const campos = linha.querySelectorAll('input');
        const preenchida = Array.from(campos).some((campo) => campo.value.trim() !== '');
        campos.forEach((campo) => {
            campo.required = preenchida;
        });
    });
    atualizarLinhas();
});
