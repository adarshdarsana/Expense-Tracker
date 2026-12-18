document.addEventListener('DOMContentLoaded', () => {
    const deleteModal = document.getElementById('deleteConfirmModal');
    if (!deleteModal) {
        return;
    }

    deleteModal.addEventListener('show.bs.modal', (event) => {
        const trigger = event.relatedTarget;
        if (!trigger) {
            return;
        }

        const actionUrl = trigger.getAttribute('data-action');
        const message = trigger.getAttribute('data-message') || 'Are you sure you want to delete this item? This action cannot be undone.';

        const form = document.getElementById('deleteConfirmForm');
        const messageEl = document.getElementById('deleteConfirmMessage');

        if (form && actionUrl) {
            form.setAttribute('action', actionUrl);
        }
        if (messageEl) {
            messageEl.textContent = message;
        }
    });
});
