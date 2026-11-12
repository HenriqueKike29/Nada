(function () {
    document.querySelectorAll('.painel-filtro-form').forEach(function (form) {
        const formatSelect = form.querySelector('.formato-exportacao');
        const exportButton = form.querySelector('.btn-exportar');
        const exportLabel = exportButton ? exportButton.querySelector('.texto-exportacao') : null;

        if (!formatSelect || !exportLabel) {
            return;
        }

        function updateExportLabel() {
            exportLabel.textContent = formatSelect.value === 'csv' ? 'Exportar CSV' : 'Exportar Excel (XLSX)';
        }

        formatSelect.addEventListener('change', updateExportLabel);
        updateExportLabel();
    });
})();
