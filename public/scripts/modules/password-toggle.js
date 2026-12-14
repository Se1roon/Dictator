// Show/Hide password for every toggle button on the page.
// Labels come from the page (data-label-show / data-label-hide), so they are in the page's language.

export function initPasswordToggles() {
    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        const input = document.getElementById(button.getAttribute('aria-controls'));

        if (!input) return;

        const labels = {
            show: button.dataset.labelShow || 'Show password',
            hide: button.dataset.labelHide || 'Hide password',
        };

        button.addEventListener('click', () => {
            const isVisible = input.type === 'text';

            input.type = isVisible ? 'password' : 'text';
            button.setAttribute('aria-pressed', String(!isVisible));
            button.setAttribute('aria-label', isVisible ? labels.show : labels.hide);
        });
    });
}
