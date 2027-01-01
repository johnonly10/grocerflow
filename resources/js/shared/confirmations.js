/** Asks before submitting a <form data-confirm="Question?" data-confirm-button="Archive">. */
export function initConfirmations() {
    document.addEventListener('submit', async (event) => {
        const form = event.target;

        if (!form.dataset.confirm || form.dataset.confirmed) {
            return;
        }

        event.preventDefault();
        const { submitter } = event;
        let confirmed;

        try {
            const { confirmAction } = await import('../libraries/sweetalert');
            confirmed = await confirmAction(form.dataset.confirm, form.dataset.confirmButton, submitter?.classList.contains('btn-outline-danger'));
        } catch {
            confirmed = window.confirm(form.dataset.confirm);
        }

        if (confirmed) {
            form.dataset.confirmed = 'true';
            form.requestSubmit(submitter);
        }
    });
}
