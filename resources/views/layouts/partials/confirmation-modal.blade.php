<div class="confirmation-modal" data-shared-confirmation hidden>
    <section class="confirmation-dialog" role="dialog" aria-modal="true" aria-labelledby="shared-confirmation-title" aria-describedby="shared-confirmation-message" tabindex="-1">
        <div class="confirmation-icon">
            @include('layouts.partials.icon', ['name' => 'alert-circle'])
        </div>
        <h2 id="shared-confirmation-title" data-confirmation-title></h2>
        <p id="shared-confirmation-message" data-confirmation-message></p>
        <div class="confirmation-actions">
            <button class="btn btn-secondary" type="button" data-confirmation-cancel>Batalkan</button>
            <button class="btn btn-primary" type="button" data-confirmation-accept></button>
        </div>
    </section>
</div>

@push('scripts')
    <script>
        (() => {
            const modal = document.querySelector('[data-shared-confirmation]');
            const forms = [...document.querySelectorAll('form')].filter((form) => (
                form.hasAttribute('data-confirmation-title') || form.querySelector('[data-confirmation-title]')
            ));
            if (!modal || forms.length === 0) return;

            const title = modal.querySelector('[data-confirmation-title]');
            const message = modal.querySelector('[data-confirmation-message]');
            const cancelButton = modal.querySelector('[data-confirmation-cancel]');
            const acceptButton = modal.querySelector('[data-confirmation-accept]');
            const allowedSubmissions = new WeakSet();
            let activeForm = null;
            let activeConfig = null;
            let activeSubmitter = null;
            let focusReturnTarget = null;
            let submissionStarted = false;

            const selectedCount = (form, config) => {
                const selector = config.dataset.confirmationCountSelector || form.dataset.confirmationCountSelector;
                return selector ? form.querySelectorAll(selector).length : 1;
            };

            const closeModal = () => {
                if (modal.hidden || modal.classList.contains('is-closing')) return;

                modal.classList.remove('is-open');
                modal.classList.add('is-closing');
                const finishClosing = (event) => {
                    if (event.target !== modal || event.animationName !== 'confirmation-modal-fade-out') return;

                    modal.hidden = true;
                    modal.classList.remove('is-closing');
                    modal.removeEventListener('animationend', finishClosing);
                    activeForm = null;
                    activeConfig = null;
                    activeSubmitter = null;
                    submissionStarted = false;
                    cancelButton.disabled = false;
                    acceptButton.disabled = false;
                    focusReturnTarget?.focus();
                };
                modal.addEventListener('animationend', finishClosing);
            };

            const openModal = (form, config, submitter) => {
                activeForm = form;
                activeConfig = config;
                activeSubmitter = submitter;
                focusReturnTarget = submitter;
                title.textContent = config.dataset.confirmationTitle;
                message.textContent = config.dataset.confirmationMessage.replace(':count', selectedCount(form, config));
                acceptButton.textContent = config.dataset.confirmationAcceptLabel || 'Ya, Lanjutkan';
                cancelButton.disabled = false;
                acceptButton.disabled = false;
                modal.hidden = false;
                modal.classList.remove('is-closing');
                window.requestAnimationFrame(() => {
                    modal.classList.add('is-open');
                    cancelButton.focus();
                });
            };

            forms.forEach((form) => {
                form.addEventListener('submit', (event) => {
                    if (allowedSubmissions.has(form)) {
                        allowedSubmissions.delete(form);
                        return;
                    }

                    const submitter = event.submitter;
                    const config = submitter?.hasAttribute('data-confirmation-title') ? submitter : form;
                    if (!config.hasAttribute('data-confirmation-title')) return;

                    if (selectedCount(form, config) === 0) {
                        event.preventDefault();
                        return;
                    }

                    event.preventDefault();
                    openModal(form, config, submitter);
                });
            });

            cancelButton.addEventListener('click', closeModal);
            modal.addEventListener('click', (event) => {
                if (event.target === modal) closeModal();
            });
            modal.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    event.preventDefault();
                    closeModal();
                    return;
                }

                if (event.key !== 'Tab') return;

                if (event.shiftKey && document.activeElement === cancelButton) {
                    event.preventDefault();
                    acceptButton.focus();
                } else if (!event.shiftKey && document.activeElement === acceptButton) {
                    event.preventDefault();
                    cancelButton.focus();
                }
            });
            acceptButton.addEventListener('click', () => {
                if (submissionStarted || !activeForm || !activeForm.isConnected) return;

                if (selectedCount(activeForm, activeConfig) === 0) {
                    closeModal();
                    return;
                }

                submissionStarted = true;
                cancelButton.disabled = true;
                acceptButton.disabled = true;
                allowedSubmissions.add(activeForm);
                if (activeSubmitter?.form === activeForm && !activeSubmitter.disabled) {
                    activeForm.requestSubmit(activeSubmitter);
                    return;
                }

                activeForm.requestSubmit();
            });
        })();
    </script>
@endpush
