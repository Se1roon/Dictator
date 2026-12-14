// Filter forms apply as soon as a dropdown changes or Enter is pressed in the search box;
// their Filter button is only needed without JavaScript.

export function initAutosubmitForms() {
    document.querySelectorAll('form[data-autosubmit]').forEach((form) => {
        const controls = document.querySelectorAll(`[form="${form.id}"]`);

        controls.forEach((control) => {
            if (control.matches('[data-autosubmit-button]')) {
                control.hidden = true;
            } else if (control.tagName === 'SELECT' || control.type === 'date') {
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
}
