document.addEventListener('click', (event) => {
    const infoButton = event.target.closest('.btn-info-historico');
    if (infoButton) {
        const dialog = document.getElementById('historico-info-dialog');
        const listaDetalhes = dialog.querySelector('dl');
        const detalhes = JSON.parse(infoButton.dataset.detalhes);
        listaDetalhes.replaceChildren();

        Object.entries(detalhes).forEach(([rotulo, valor]) => {
            const termo = document.createElement('dt');
            const descricao = document.createElement('dd');
            termo.textContent = rotulo;
            descricao.textContent = valor === '' ? '—' : String(valor);
            listaDetalhes.append(termo, descricao);
        });

        dialog.showModal();
        return;
    }

    if (event.target.matches('[data-fechar-info]')) {
        document.getElementById('historico-info-dialog').close();
    }

    if (event.target.id === 'historico-info-dialog') {
        event.target.close();
    }
});
