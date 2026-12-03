document.querySelectorAll('[data-testemunhas]').forEach((formulario) => {
    const lista = formulario.querySelector('[data-testemunhas-lista]');
    const adicionar = formulario.querySelector('[data-adicionar-testemunha]');

    if (!lista || !adicionar) {
        return;
    }

    const criarLinha = () => {
        const linha = document.createElement('div');
        linha.className = 'testemunha-linha';
        const opcoesIndicativos = Object.entries(window.indicativosPaises).map(([indicativo, pais]) =>
            `<option value="${indicativo}">${pais}</option>`
        ).join('');
        linha.innerHTML = `
            <label class="testemunha-campo">
                Nome
                <input type="text" name="testemunha_nome[]" maxlength="255" autocomplete="off">
            </label>
            <div class="testemunha-campo indicativo-campo">
                <span>Indicativo</span>
                <details class="comparacao-materiais-menu indicativo-menu">
                    <summary class="comparacao-materiais-resumo" data-indicativo-resumo>Portugal (+351)</summary>
                    <div class="comparacao-materiais-painel indicativo-painel">
                        <input type="search" class="comparacao-materiais-pesquisa" data-pesquisa-indicativo placeholder="Pesquisar país ou código..." aria-label="Pesquisar país ou indicativo" autocomplete="off">
                        <select name="testemunha_indicativo[]" class="indicativo-opcoes" size="7" autocomplete="tel-country-code" aria-label="Indicativo do país">${opcoesIndicativos}</select>
                        <p class="indicativo-sem-resultados" data-indicativo-vazio hidden>Nenhum país encontrado.</p>
                    </div>
                </details>
            </div>
            <label class="testemunha-campo">
                Contacto
                <input type="text" name="testemunha_contacto[]" inputmode="numeric" pattern="[0-9]{4,14}" minlength="4" maxlength="12" title="Introduza 4 ou mais algarismos; o número completo não pode ultrapassar 15 algarismos." autocomplete="tel-national">
            </label>
            <button class="btn-remover-testemunha" type="button" aria-label="Remover testemunha">Remover</button>
        `;
        return linha;
    };

    const contactoValido = (indicativo, contacto) =>
        /^[0-9]{4,14}$/.test(contacto) && indicativo in window.indicativosPaises
        && indicativo.slice(1).length + contacto.length <= 15;

    const atualizarLinhas = () => {
        const linhas = Array.from(lista.querySelectorAll('.testemunha-linha'));
        const pares = new Map();

        linhas.forEach((linha) => {
            const nome = linha.querySelector('[name="testemunha_nome[]"]');
            const indicativo = linha.querySelector('[name="testemunha_indicativo[]"]');
            const contacto = linha.querySelector('[name="testemunha_contacto[]"]');
            const preenchida = nome.value.trim() !== '' || contacto.value.trim() !== '';
            nome.required = preenchida;
            indicativo.required = preenchida;
            contacto.required = preenchida;
            contacto.maxLength = 15 - indicativo.value.slice(1).length;
            contacto.setCustomValidity(
                contacto.value !== '' && !contactoValido(indicativo.value, contacto.value.trim())
                    ? 'Introduza 4 ou mais algarismos; o número completo não pode ultrapassar 15 algarismos.'
                    : ''
            );

            if (nome.value.trim() !== '' && contactoValido(indicativo.value, contacto.value.trim())) {
                const nomeNormalizado = nome.value.trim().replace(/\s+/g, ' ').normalize('NFC').toLocaleLowerCase();
                const chave = `${nomeNormalizado}\0${indicativo.value}\0${contacto.value.trim()}`;
                pares.set(chave, (pares.get(chave) || 0) + 1);
            }
        });

        linhas.forEach((linha) => {
            const nome = linha.querySelector('[name="testemunha_nome[]"]');
            const indicativo = linha.querySelector('[name="testemunha_indicativo[]"]');
            const contacto = linha.querySelector('[name="testemunha_contacto[]"]');
            if (nome.value.trim() === '' || !contactoValido(indicativo.value, contacto.value.trim())) {
                return;
            }
            const nomeNormalizado = nome.value.trim().replace(/\s+/g, ' ').normalize('NFC').toLocaleLowerCase();
            const chave = `${nomeNormalizado}\0${indicativo.value}\0${contacto.value.trim()}`;
            if (pares.get(chave) > 1) {
                contacto.setCustomValidity('Esta testemunha já foi adicionada neste salvamento.');
            }
        });
    };

    adicionar.addEventListener('click', () => {
        const linha = criarLinha();
        lista.appendChild(linha);
        configurarPesquisaIndicativos(linha);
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
        configurarPesquisaIndicativos(linha);
        const campos = linha.querySelectorAll('[name="testemunha_nome[]"], [name="testemunha_contacto[]"]');
        const preenchida = Array.from(campos).some((campo) => campo.value.trim() !== '');
        linha.querySelectorAll('[name="testemunha_nome[]"], [name="testemunha_indicativo[]"], [name="testemunha_contacto[]"]').forEach((campo) => {
            campo.required = preenchida;
        });
    });
    atualizarLinhas();
});
