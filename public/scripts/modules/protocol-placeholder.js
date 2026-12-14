// Server dialog: the endpoint placeholder follows the chosen protocol.

export function initProtocolPlaceholders() {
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
}
