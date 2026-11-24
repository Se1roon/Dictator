// Small enhancements for signed-in pages. Everything also works without JavaScript:
// dialog links are real links (/servers/new, /servers/{id}/edit) that render the dialog open.

(() => {
    const showModal = (dialog) => {
        if (dialog.open)
            dialog.close(); // opened by the server as a plain element; reopen it as a modal
        dialog.showModal();
    };

    document.addEventListener('DOMContentLoaded', () => {
        // Links that open a dialog in place instead of loading its page
        document.querySelectorAll('[data-dialog-open]').forEach((link) => {
            link.addEventListener('click', (event) => {
                const dialog = document.getElementById(link.dataset.dialogOpen);

                if (!dialog)
                    return;

                event.preventDefault();
                showModal(dialog);
            });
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
                const closeUrl = dialog.dataset.closeUrl;

                if (closeUrl && window.location.pathname !== closeUrl)
                    history.replaceState(null, '', closeUrl);
            });
        });

        // Ask before destructive actions, e.g. deleting a server
        document.querySelectorAll('[data-confirm]').forEach((control) => {
            control.addEventListener('click', (event) => {
                if (!window.confirm(control.dataset.confirm))
                    event.preventDefault();
            });
        });

        // Filter forms apply as soon as a dropdown changes or Enter is pressed in the search box;
        // their Filter button is only needed without JavaScript
        document.querySelectorAll('form[data-autosubmit]').forEach((form) => {
            const controls = document.querySelectorAll(`[form="${form.id}"]`);

            controls.forEach((control) => {
                if (control.matches('[data-autosubmit-button]')) {
                    control.hidden = true;
                } else if (control.tagName === 'SELECT') {
                    control.addEventListener('change', () => form.requestSubmit());
                } else if (control.type === 'search') {
                    control.addEventListener('keydown', (event) => {
                        if (event.key === 'Enter') {
                            event.preventDefault();
                            form.requestSubmit();
                        }
                    });
                    control.addEventListener('search', () => form.requestSubmit()); // the "clear" × in the box
                }
            });
        });

        // The endpoint placeholder follows the chosen protocol
        document.querySelectorAll('[data-protocol-select]').forEach((select) => {
            const input = document.getElementById(select.dataset.protocolSelect);

            if (!input)
                return;

            const sync = () => {
                input.placeholder = select.value === 'tcp'
                    ? 'db.example.com:5432'
                    : `${select.value}://api.example.com/health`;
            };

            select.addEventListener('change', sync);
            sync();
        });
    });
})();
