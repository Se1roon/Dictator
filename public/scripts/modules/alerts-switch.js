// Server page: the "Email alerts" switch. Sent with fetch() (fetch-form.js); when the server
// confirms, the switch flips and the text under it changes, without reloading the page.
// The server answers { "alertsEnabled": true, "message": "..." }.

export function initAlertsSwitch() {
    document.querySelectorAll('form[data-alerts-switch]').forEach((form) => {
        const button = form.querySelector('[role="switch"]');

        form.addEventListener('fetch-form:success', (event) => {
            const enabled = event.detail.alertsEnabled === true;

            button.setAttribute('aria-checked', String(enabled));
            button.title = enabled ? button.dataset.titleOn : button.dataset.titleOff;
            form.elements.namedItem('enabled').value = enabled ? '0' : '1'; // the next click turns it back

            // Both versions of the text are on the page; show the one that matches
            document.querySelectorAll('[data-alerts-details]').forEach((details) => {
                details.hidden = (details.dataset.alertsDetails === 'on') !== enabled;
            });
        });
    });
}
