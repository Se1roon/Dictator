// Texts the scripts show themselves (network errors, "Reload"...), in the page's language.
// The server writes them into <script type="application/json" id="script-messages"> (views/_scriptMessages).

let messages = null;

export function message(key) {
    messages ??= JSON.parse(document.getElementById('script-messages')?.textContent || '{}');

    return messages[key] ?? key;
}
