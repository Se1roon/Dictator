// Validation rules that HTML attributes can't express. Plain functions without the page, so they
// can be tested on their own (tests/js). Each returns null when the value is fine, or a problem code;
// the message for a code comes from the field's data-error-<code> attribute (see validation.js).
//
// The server checks everything again (Password::problem(), ServerForm, AvatarProcessor):
// these rules only spare a round trip. They may let through something the server then refuses,
// but must never refuse a value the server would accept.

/**
 * Number of characters as PHP's mb_strlen() counts them (code points, so "ą" or an emoji is one).
 */
export function characterCount(value) {
    return [...value].length;
}

/**
 * Password::problem(): at least one number and one symbol (letters, numbers and spaces aren't symbols).
 * Length is checked separately, from the field's minlength / maxlength.
 */
export function passwordProblem(value) {
    const hasNumber = /[0-9]/.test(value);
    const hasSymbol = /[^\p{L}\p{N}\s]/u.test(value);

    return hasNumber && hasSymbol ? null : 'needs_number_and_symbol';
}

/**
 * ServerForm: what to check for each protocol.
 *   http / https: a URL with that scheme, or without a scheme ("api.example.com/health")
 *   tcp:          host:port, e.g. db.example.com:5432 or [2001:db8::1]:5432
 *
 * Codes: invalid_http, invalid_https, invalid_tcp, tcp_scheme, port_range.
 */
export function endpointProblem(value, protocol) {
    return protocol === 'tcp' ? tcpProblem(value) : urlProblem(value, protocol);
}

function urlProblem(value, protocol) {
    const invalid = `invalid_${protocol}`;

    if (/\s/.test(value))
        return invalid;

    // Scheme and host only, as the server reads them (parse_url). Not new URL(): it refuses some
    // addresses the server accepts (e.g. host "999.1.1.1"), and this check must never be stricter.
    const url = value.includes('://') ? value : `${protocol}://${value}`;
    const match = /^([a-zA-Z][a-zA-Z0-9+.-]*):\/\/(?:[^@/?#]*@)?(\[[^\]]*\]|[^:/?#]*)/.exec(url);

    if (!match || match[1].toLowerCase() !== protocol)
        return invalid;

    return isValidHost(match[2].replace(/^\[|\]$/g, '')) ? null : invalid;
}

function tcpProblem(value) {
    if (value.includes('://'))
        return 'tcp_scheme';

    const match = /^(?:\[([0-9a-fA-F:.]+)\]|([^:\s/]+)):(\d{1,5})$/.exec(value);

    if (!match)
        return 'invalid_tcp';

    const host = match[1] ?? match[2];
    const port = Number(match[3]);

    if (!isValidHost(host))
        return 'invalid_tcp';

    if (port < 1 || port > 65535)
        return 'port_range';

    return null;
}

/**
 * An IP address or a host name (single words such as "localhost" or a Docker service name included).
 */
export function isValidHost(host) {
    const ipv4 = /^(25[0-5]|2[0-4]\d|1?\d?\d)(\.(25[0-5]|2[0-4]\d|1?\d?\d)){3}$/;
    const ipv6 = /^[0-9a-fA-F:.]+$/;
    const label = /^[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?$/;

    if (ipv4.test(host) || (host.includes(':') && ipv6.test(host)))
        return true;

    if (host === '' || host.length > 253)
        return false;

    return host.replace(/\.$/, '').split('.').every((part) => label.test(part));
}

/**
 * Uploaded picture (AvatarProcessor): one of the accepted extensions and not over the size limit.
 * The server also looks at what the file really is; a browser can only go by the name.
 *
 * @param {{name: string, size: number}} file
 * @param {string} accept      the input's accept attribute, e.g. ".jpg,.jpeg,.png,.webp"
 * @param {number} maxBytes
 */
export function fileProblem(file, accept, maxBytes) {
    const extensions = accept.split(',').map((extension) => extension.trim().toLowerCase()).filter(Boolean);
    const name = file.name.toLowerCase();

    if (extensions.length > 0 && !extensions.some((extension) => name.endsWith(extension)))
        return 'type';

    if (file.size > maxBytes)
        return 'too_large';

    return null;
}
