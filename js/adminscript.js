document.addEventListener('DOMContentLoaded', function () {
    const toggleBtn = document.getElementById('navToggle');
    const navLinks = document.getElementById('navLinks');

    if (toggleBtn && navLinks) {
        toggleBtn.addEventListener('click', function () {
            navLinks.classList.toggle('open');
        });
    }

    function cancelarEdicao(tr) {
        const span = tr.querySelector('.mat-nome');
        const input = tr.querySelector('.mat-nome-input');
        const editarBtn = tr.querySelector('.btn-editar');
        const guardarBtn = tr.querySelector('.btn-guardar');

        input.value = span.textContent;
        span.style.display = 'inline';
        input.style.display = 'none';
        editarBtn.style.display = 'inline-block';
        guardarBtn.style.display = 'none';
    }

    document.querySelectorAll('.btn-editar').forEach(btn => {
        btn.addEventListener('click', function () {
            const tr = this.closest('tr');

            document.querySelectorAll('.mat-nome-input').forEach(input => {
                const outraTr = input.closest('tr');
                if (outraTr !== tr && input.style.display !== 'none') {
                    cancelarEdicao(outraTr);
                }
            });

            const span = tr.querySelector('.mat-nome');
            const input = tr.querySelector('.mat-nome-input');
            const guardarBtn = tr.querySelector('.btn-guardar');

            span.style.display = 'none';
            input.style.display = 'inline-block';
            this.style.display = 'none';
            guardarBtn.style.display = 'inline-block';
            input.focus();
        });
    });

    document.querySelectorAll('.mat-form').forEach(form => {
        form.addEventListener('submit', function () {
            const input = this.closest('tr').querySelector('.mat-nome-input');
            this.querySelector('.mat-nome-hidden').value = input.value;
        });
    });

    document.querySelectorAll('.admin-manage-search-input').forEach(input => {
        const table = input.closest('.admin-manage-table-wrap').querySelector('.admin-manage-table');
        const status = input.parentElement.querySelector('.admin-manage-search-status');
        const rows = Array.from(table.querySelectorAll('tbody tr'));

        function normalize(text) {
            return text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase();
        }

        function filtrarLista() {
            const pesquisa = normalize(input.value.trim());
            let resultados = 0;

            rows.forEach(row => {
                const nome = normalize(row.querySelector('.mat-nome').textContent);
                const corresponde = nome.includes(pesquisa);
                row.hidden = !corresponde;
                if (corresponde) {
                    resultados++;
                }
            });

            status.textContent = resultados === 0
                ? input.dataset.emptyMessage
                : `${resultados} ${resultados === 1 ? 'resultado' : 'resultados'}`;
        }

        input.addEventListener('input', filtrarLista);
        filtrarLista();
    });
});
