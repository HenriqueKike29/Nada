(function () {
    document.addEventListener('click', function (event) {
        if (!(event.target instanceof Element)) {
            return;
        }

        const trigger = event.target.closest('[data-grafico-tabela]');
        if (trigger) {
            const dialogId = trigger.getAttribute('data-grafico-tabela');
            const dialog = document.getElementById(dialogId);
            if (dialog && typeof dialog.showModal === 'function') {
                dialog.showModal();
            }
            return;
        }

        const dialog = event.target.closest('dialog.grafico-tabela-dialog');
        if (dialog && event.target === dialog) {
            dialog.close();
        }
    });
})();
