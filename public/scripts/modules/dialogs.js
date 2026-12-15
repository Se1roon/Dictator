// Dialogs (Add server, Edit server). Without JavaScript their links are real pages
// (/servers/new, /servers/{id}/edit) that render the dialog already open.

const showModal = (dialog) => {
    if (dialog.open)
        dialog.close(); // opened by the server as a plain element; reopen it as a modal
    dialog.showModal();
};

export function initDialogs() {
    // Links that open a dialog in place instead of loading its page. One listener on the document,
    // so links inside auto-refreshed parts of the page keep working after they are replaced.
    document.addEventListener('click', (event) => {
        const link = event.target.closest('[data-dialog-open]');
        const dialog = link && document.getElementById(link.dataset.dialogOpen);

        if (!dialog)
            return;

        event.preventDefault();
        showModal(dialog);
    });

    document.querySelectorAll('dialog.modal').forEach((dialog) => {
        // Rendered open (e.g. after a failed submit): make it a real modal
        if (dialog.open)
            showModal(dialog);

        // Cancel / × close the dialog instead of navigating
        dialog.querySelectorAll('[data-dialog-close]').forEach((control) => {
            control.addEventListener('click', (event) => {
                event.preventDefault();
                dialog.close();
            });
        });

        // Clicking the dark backdrop closes it too
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog)
                dialog.close();
        });

        // After closing, show the page's own address (e.g. /servers/new -> /)
        dialog.addEventListener('close', () => {
            // Also fired (later) for the close() in showModal(); by then the dialog is open again
            if (dialog.open)
                return;

            const closeUrl = dialog.dataset.closeUrl;

            if (closeUrl && window.location.pathname !== closeUrl)
                history.replaceState(null, '', closeUrl);
        });
    });
}
