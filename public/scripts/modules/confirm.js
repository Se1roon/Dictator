// Ask before destructive actions, e.g. deleting a server: <button data-confirm="Delete...?">

export function initConfirmations() {
    document.querySelectorAll('[data-confirm]').forEach((control) => {
        control.addEventListener('click', (event) => {
            if (!window.confirm(control.dataset.confirm))
                event.preventDefault();
        });
    });
}
