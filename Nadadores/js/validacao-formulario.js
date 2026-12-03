(function () {
    let sequenciaCampo = 0;

    function mensagemValidacao(campo) {
        const validade = campo.validity;

        if (validade.customError) {
            return campo.validationMessage;
        }
        if (validade.valueMissing) {
            return 'Preencha este campo.';
        }
        if (validade.typeMismatch && campo.type === 'email') {
            return 'Introduza um endereço de email válido.';
        }
        if (validade.patternMismatch) {
            return campo.name === 'testemunha_contacto[]'
                ? 'Introduza um contacto válido para o indicativo selecionado.'
                : 'Use o formato indicado.';
        }
        if (validade.rangeUnderflow) {
            return 'O valor deve ser igual ou superior a ' + campo.min + '.';
        }
        if (validade.rangeOverflow) {
            return 'O valor deve ser igual ou inferior a ' + campo.max + '.';
        }
        if (validade.tooShort) {
            return 'Introduza pelo menos ' + campo.minLength + ' caracteres.';
        }
        if (validade.tooLong) {
            return 'Não ultrapasse ' + campo.maxLength + ' caracteres.';
        }
        if (validade.badInput || validade.stepMismatch) {
            return 'Introduza um valor válido.';
        }
        return 'Verifique o valor introduzido.';
    }

    function initializeForm(form) {
        if (form.dataset.validacaoInicializada === 'true') {
            return;
        }
        form.dataset.validacaoInicializada = 'true';

        function synchronizeFields() {
            form.querySelectorAll('input, select, textarea').forEach(function (campo) {
                if (!campo.id) {
                    campo.id = 'campo-registo-' + (++sequenciaCampo);
                }
            });
        }

        function updateFieldError(campo, mostrarErro) {
            const erroId = campo.id + '-erro-validacao';
            let erro = document.getElementById(erroId);

            if (!mostrarErro || campo.validity.valid) {
                campo.removeAttribute('aria-invalid');
                if (erro) {
                    erro.remove();
                }
                const descricoes = (campo.getAttribute('aria-describedby') || '').split(/\s+/).filter(function (id) {
                    return id && id !== erroId;
                });
                if (descricoes.length) {
                    campo.setAttribute('aria-describedby', descricoes.join(' '));
                } else {
                    campo.removeAttribute('aria-describedby');
                }
                return;
            }

            campo.setAttribute('aria-invalid', 'true');
            if (!erro) {
                erro = document.createElement('span');
                erro.className = 'erro-validacao-campo';
                erro.id = erroId;
                erro.setAttribute('role', 'status');
                campo.insertAdjacentElement('afterend', erro);
            }
            erro.textContent = mensagemValidacao(campo);
            const descricoes = (campo.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean);
            if (!descricoes.includes(erroId)) {
                descricoes.push(erroId);
                campo.setAttribute('aria-describedby', descricoes.join(' '));
            }
        }

        synchronizeFields();
        form.addEventListener('invalid', function (event) {
            updateFieldError(event.target, true);
        }, true);
        form.addEventListener('input', function (event) {
            if (event.target.matches('input, select, textarea') && event.target.hasAttribute('aria-invalid')) {
                updateFieldError(event.target, true);
            }
        });
        form.addEventListener('change', function (event) {
            if (event.target.matches('input, select, textarea') && event.target.hasAttribute('aria-invalid')) {
                updateFieldError(event.target, true);
            }
        });

        new MutationObserver(synchronizeFields).observe(form, {
            attributes: true,
            attributeFilter: ['required'],
            childList: true,
            subtree: true
        });
    }

    document.querySelectorAll('form').forEach(function (form) {
        if (form.querySelector('.formulario-registo')) {
            initializeForm(form);
        }
    });
})();
