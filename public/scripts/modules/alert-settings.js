// Alert settings page: saved with fetch() (fetch-form.js). The test email goes to the saved address,
// so after saving, the address in "Send a test email to …" changes to the new one.
// The server answers { "message": "...", "settings": { "recipientEmail": "...", ... } }.

export function initAlertSettings() {
    const form = document.getElementById('alert-settings-form');

    form?.addEventListener('fetch-form:success', (event) => {
        const recipient = event.detail.settings?.recipientEmail;

        if (typeof recipient === 'string')
            document.querySelectorAll('[data-recipient-email]').forEach((element) => {
                element.textContent = recipient;
            });
    });
}
