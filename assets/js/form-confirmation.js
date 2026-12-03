document.addEventListener('DOMContentLoaded', function () {
    const forms = document.querySelectorAll('.form-container-box form[data-confirm-message]');

    if (!forms.length) {
        return;
    }

    const backdrop = document.createElement('div');
    backdrop.className = 'form-confirmation-backdrop';
    backdrop.innerHTML = `
        <section class="form-confirmation-dialog" role="dialog" aria-modal="true" aria-labelledby="form-confirmation-title" aria-describedby="form-confirmation-message">
            <div class="form-confirmation-icon" aria-hidden="true">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <h2 class="form-confirmation-title" id="form-confirmation-title">Periksa Kembali Data</h2>
            <p class="form-confirmation-message" id="form-confirmation-message"></p>
            <div class="form-confirmation-actions">
                <button type="button" class="form-confirmation-button form-confirmation-cancel">Periksa Kembali</button>
                <button type="button" class="form-confirmation-button form-confirmation-submit">Ya, Lanjutkan</button>
            </div>
        </section>
    `;
    document.body.appendChild(backdrop);

    const message = backdrop.querySelector('.form-confirmation-message');
    const cancelButton = backdrop.querySelector('.form-confirmation-cancel');
    const submitButton = backdrop.querySelector('.form-confirmation-submit');
    let activeForm = null;
    let previousFocus = null;

    function closeDialog() {
        backdrop.classList.remove('is-visible');
        document.body.style.overflow = '';
        activeForm = null;

        if (previousFocus) {
            previousFocus.focus();
            previousFocus = null;
        }
    }

    forms.forEach(function (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            activeForm = form;
            previousFocus = document.activeElement;
            message.textContent = form.dataset.confirmMessage;
            backdrop.classList.add('is-visible');
            document.body.style.overflow = 'hidden';
            cancelButton.focus();
        });
    });

    cancelButton.addEventListener('click', closeDialog);

    submitButton.addEventListener('click', function () {
        if (activeForm) {
            const formToSubmit = activeForm;
            closeDialog();
            formToSubmit.submit();
        }
    });

    backdrop.addEventListener('click', function (event) {
        if (event.target === backdrop) {
            closeDialog();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (!backdrop.classList.contains('is-visible')) {
            return;
        }

        if (event.key === 'Escape') {
            closeDialog();
        } else if (event.key === 'Tab') {
            if (event.shiftKey && document.activeElement === cancelButton) {
                event.preventDefault();
                submitButton.focus();
            } else if (!event.shiftKey && document.activeElement === submitButton) {
                event.preventDefault();
                cancelButton.focus();
            }
        }
    });
});
