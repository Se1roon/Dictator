// The JavaScript of the app in a real browser: client-side validation, fetch() forms, toasts, the live
// server status, the add-server dialog and the account page's file check. Drives headless Chrome or Edge
// over the DevTools protocol with Node's built-in WebSocket (Node 22+, no packages).
// Account: user.browser@example.com, deleted at the end.
//
// Usage: node tests/e2e/browser.mjs        (BROWSER=/path/to/chrome to choose the browser)
// Exit code: 0 passed, 1 failed, 77 skipped (no Chrome or Edge found).
import { spawn, execFileSync } from 'node:child_process';
import { existsSync, mkdtempSync, readdirSync, readFileSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..', '..');
const EMAIL = 'user.browser@example.com';
const PASSWORD = 'Browser!Password-1';
const DEBUG_PORT = 9333;

// A setting from the environment, else from .env, else the default of docker-compose.yaml
const dotenv = existsSync(join(ROOT, '.env')) ? readFileSync(join(ROOT, '.env'), 'utf8') : '';
const setting = (name, fallback) => process.env[name]
    || dotenv.match(new RegExp(`^${name}=["']?([^"'\\r\\n]*)`, 'm'))?.[1]
    || fallback;
const BASE = `https://localhost:${setting('HTTPS_HOST_PORT', '8443')}`;
const MAILPIT = `http://localhost:${setting('MAILPIT_HOST_PORT', '8025')}`;

function findBrowser() {
    if (process.env.BROWSER) return existsSync(process.env.BROWSER) ? process.env.BROWSER : null;
    const candidates = [
        'C:/Program Files/Google/Chrome/Application/chrome.exe',
        'C:/Program Files (x86)/Google/Chrome/Application/chrome.exe',
        `${process.env.LOCALAPPDATA}/Google/Chrome/Application/chrome.exe`,
        'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',
        'C:/Program Files/Microsoft/Edge/Application/msedge.exe',
        '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
        '/Applications/Microsoft Edge.app/Contents/MacOS/Microsoft Edge',
        '/usr/bin/google-chrome', '/usr/bin/chromium', '/usr/bin/chromium-browser', '/usr/bin/microsoft-edge',
    ];
    // Some Windows installs keep Edge in a versioned folder only
    const edgeCore = 'C:/Program Files (x86)/Microsoft/EdgeCore';
    if (existsSync(edgeCore))
        for (const version of readdirSync(edgeCore).sort().reverse()) candidates.push(`${edgeCore}/${version}/msedge.exe`);
    return candidates.find((path) => existsSync(path)) ?? null;
}

let pass = 0, fail = 0;
const check = (label, ok, extra = '') => { ok ? pass++ : fail++; console.log(`${ok ? 'PASS' : 'FAIL'} ${label}${ok || !extra ? '' : `  [${extra}]`}`); };
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const sql = (query) => execFileSync('docker', ['compose', 'exec', '-T', 'db', 'sh', '-c',
    `psql -U "$POSTGRES_USER" -d "$POSTGRES_DB" -tA -c "${query.replace(/"/g, '\\"')}"`],
    { cwd: ROOT, env: { ...process.env, MSYS_NO_PATHCONV: '1' } }).toString().trim();
const cleanup = async () => {
    sql(`delete from users where email ilike '%.browser@example.com'; delete from login_attempts where email ilike '%.browser@example.com'`);
    await fetch(`${MAILPIT}/api/v1/search?query=${encodeURIComponent('to:browser@example.com')}`, { method: 'DELETE' });
};

const browserPath = findBrowser();
if (!browserPath) {
    console.log('SKIP no Chrome or Edge found; set BROWSER=/path/to/chrome to run the browser tests');
    process.exit(77);
}
try {
    await fetch(`${MAILPIT}/api/v1/info`);
    sql('select 1');
} catch {
    console.error(`Mailpit or the database doesn't answer. Start the app first: docker compose up -d`);
    process.exit(2);
}

// ---- DevTools protocol
const profile = mkdtempSync(join(tmpdir(), 'dictator-e2e-'));
const browser = spawn(browserPath, ['--headless=new', '--disable-gpu', '--ignore-certificate-errors',
    `--remote-debugging-port=${DEBUG_PORT}`, `--user-data-dir=${profile}`, '--window-size=1280,900',
    '--force-prefers-reduced-motion', // no transitions to wait for
    '--no-first-run', '--no-default-browser-check', 'about:blank'], { stdio: 'ignore' });

let ws, nextId = 1;
const pending = new Map();
const listeners = [];
async function connect() {
    for (let i = 0; i < 100 && !ws; i++) {
        try {
            const targets = await (await fetch(`http://127.0.0.1:${DEBUG_PORT}/json/list`)).json();
            const page = targets.find((t) => t.type === 'page');
            if (page) ws = new WebSocket(page.webSocketDebuggerUrl);
        } catch { /* not up yet */ }
        if (!ws) await sleep(200);
    }
    if (!ws) throw new Error(`the browser didn't start: ${browserPath}`);
    await new Promise((resolve) => ws.addEventListener('open', resolve, { once: true }));
    ws.addEventListener('message', (event) => {
        const msg = JSON.parse(event.data);
        if (msg.id && pending.has(msg.id)) { pending.get(msg.id)(msg); pending.delete(msg.id); }
        else listeners.forEach((fn) => fn(msg));
    });
}
const send = (method, params = {}) => new Promise((resolve, reject) => {
    const id = nextId++;
    pending.set(id, (msg) => (msg.error ? reject(new Error(`${method}: ${msg.error.message}`)) : resolve(msg.result)));
    ws.send(JSON.stringify({ id, method, params }));
});
const evaluate = async (expression) => {
    const result = await send('Runtime.evaluate', { expression, awaitPromise: true, returnByValue: true });
    if (result.exceptionDetails) throw new Error(`evaluate: ${result.exceptionDetails.exception?.description ?? result.exceptionDetails.text}\n${expression}`);
    return result.result.value;
};
const navigate = async (path) => {
    const loaded = new Promise((resolve) => { const fn = (m) => { if (m.method === 'Page.loadEventFired') { listeners.splice(listeners.indexOf(fn), 1); resolve(); } }; listeners.push(fn); });
    await send('Page.navigate', { url: BASE + path });
    await loaded;
    await sleep(150); // modules run after load
};
const waitFor = async (expression, ms = 5000) => {
    const end = Date.now() + ms;
    while (Date.now() < end) { if (await evaluate(expression)) return true; await sleep(100); }
    return false;
};
// A marker on window survives only while no new page was loaded
const mark = () => evaluate('window.__noReload = true');
const noReload = () => evaluate('window.__noReload === true');
const toasts = () => evaluate(`[...document.querySelectorAll('.toast')].map(t => (t.classList.contains('toast--error') ? 'error: ' : 'ok: ') + t.querySelector('.toast__text').textContent)`);
const errorOf = (id) => evaluate(`document.getElementById('${id}-error')?.textContent ?? null`);
const set = (selector, value) => evaluate(`(() => { const f = document.querySelector(${JSON.stringify(selector)}); f.value = ${JSON.stringify(value)}; f.dispatchEvent(new Event('input', { bubbles: true })); f.dispatchEvent(new Event('change', { bubbles: true })); })()`);
const click = (selector) => evaluate(`document.querySelector(${JSON.stringify(selector)}).click()`);

try {
    await cleanup();
    await connect();
    await send('Page.enable');
    await send('Runtime.enable');
    await send('Network.enable');
    // English texts whatever the system language is (the texts below are checked word for word)
    await send('Network.setCookie', { name: 'dictator_lang', value: 'en', url: BASE });
    const scriptErrors = [];
    listeners.push((m) => { if (m.method === 'Runtime.exceptionThrown') scriptErrors.push(m.params.exceptionDetails.exception?.description ?? m.params.exceptionDetails.text); });

    console.log('--- registration form (client-side validation)');
    await navigate('/register');
    await mark();
    check('validation is on: browser bubbles replaced (novalidate)', await evaluate(`document.querySelector('form[data-validate]').noValidate === true`));
    await click('form[data-validate] button[type=submit]');
    await sleep(200);
    check('empty submit: no request, page stays', await noReload());
    check('  name: "Enter your name."', (await errorOf('name')) === 'Enter your name.', await errorOf('name'));
    check('  email: "Enter your email."', (await errorOf('email')) === 'Enter your email.', await errorOf('email'));
    check('  password: the server\'s length message', (await errorOf('password')) === 'Password must be at least 12 characters.', await errorOf('password'));
    check('  terms: "Accept the terms…"', (await errorOf('terms'))?.startsWith('Accept the terms'), await errorOf('terms'));
    check('  focus moves to the first invalid field', (await evaluate('document.activeElement.id')) === 'name');
    check('  aria-invalid and aria-describedby link the message', await evaluate(`(() => { const f = document.getElementById('password'); return f.getAttribute('aria-invalid') === 'true' && f.getAttribute('aria-describedby').split(' ').includes('password-error') && f.getAttribute('aria-describedby').split(' ').includes('password-hint'); })()`));
    check('  error placed before the hint', await evaluate(`document.getElementById('password-error').nextElementSibling?.id === 'password-hint'`));
    await set('#email', 'not-an-email');
    check('typing: invalid email message', (await errorOf('email')) === 'Enter a valid email address.', await errorOf('email'));
    await set('#email', EMAIL);
    check('  valid email: message gone, aria-invalid removed', (await errorOf('email')) === null && (await evaluate(`!document.getElementById('email').hasAttribute('aria-invalid')`)));
    await set('#password', 'longenoughpassword');
    check('password without number/symbol: rule message', (await errorOf('password')) === 'Password must include a number and a symbol.', await errorOf('password'));
    await set('#password', PASSWORD);
    check('  fixed: message gone', (await errorOf('password')) === null);
    await set('#name', 'Bea Browser');
    await click('#terms');
    check('  terms ticked: message gone', (await errorOf('terms')) === null);
    await click('form[data-validate] button[type=submit]');
    await waitFor(`location.pathname !== '/register'`, 8000);
    check('valid form is sent normally (account created)', sql(`select count(*) from users where email = '${EMAIL}'`) === '1');

    console.log('--- sign in');
    await navigate('/login');
    await set('#email', EMAIL);
    await set('#password', PASSWORD);
    await click('form[data-validate] button[type=submit]');
    check('signed in', await waitFor(`location.pathname === '/'`, 8000), await evaluate('location.pathname'));

    console.log('--- add server dialog');
    await navigate('/servers/new');
    await mark();
    check('dialog opens as a real modal, address kept', (await evaluate(`document.getElementById('add-server').matches(':modal')`)) && (await evaluate('location.pathname')) === '/servers/new');
    await set('#add-server-name', 'Browser check');
    await set('#add-server-protocol', 'tcp');
    await set('#add-server-endpoint', 'https://db.example.com:5432');
    await click('#add-server form button.button:not(.button--secondary)');
    await sleep(200);
    check('tcp with a scheme: the server\'s message, no request', (await errorOf('add-server-endpoint'))?.startsWith('For TCP, enter a host and port without a scheme') && (await noReload()), await errorOf('add-server-endpoint'));
    await set('#add-server-endpoint', 'db.example.com:70000');
    check('  bad port: port range message', (await errorOf('add-server-endpoint')) === 'Port must be between 1 and 65535.', await errorOf('add-server-endpoint'));
    await set('#add-server-endpoint', 'https://db.example.com');
    check('  TCP with an https:// address: scheme message', (await errorOf('add-server-endpoint'))?.startsWith('For TCP'), await errorOf('add-server-endpoint'));
    await set('#add-server-protocol', 'https');
    check('  protocol changed to HTTPS: checked again, now fine', (await errorOf('add-server-endpoint')) === null, await errorOf('add-server-endpoint'));
    await set('#add-server-protocol', 'http');
    check('  protocol changed to HTTP: https:// address no longer matches', (await errorOf('add-server-endpoint'))?.startsWith('Enter a valid URL, e.g. http://'), await errorOf('add-server-endpoint'));
    await set('#add-server-endpoint', 'http://testtarget:8000/status/500');
    check('  valid: message gone', (await errorOf('add-server-endpoint')) === null);
    await click('#add-server form button.button:not(.button--secondary)');
    await waitFor(`location.pathname === '/'`, 8000);
    const sid = sql(`select s.id from servers s join users u on u.id = s.user_id where u.email = '${EMAIL}'`);
    check('server added through the dialog', /^\d+$/.test(sid), sid);
    sql(`update servers set check_interval_seconds = 30 where id = ${sid}`);

    console.log('--- server page: alerts switch (POST with fetch)');
    await navigate(`/servers/${sid}`);
    await mark();
    const switchState = () => evaluate(`document.querySelector('[data-alerts-switch] [role=switch]').getAttribute('aria-checked')`);
    check('alerts start on', (await switchState()) === 'true');
    await click('[data-alerts-switch] [role=switch]');
    check('click: switch flips without a reload', (await waitFor(`document.querySelector('[data-alerts-switch] [role=switch]').getAttribute('aria-checked') === 'false'`)) && (await noReload()));
    check('  saved in the database', sql(`select alerts_enabled from servers where id = ${sid}`) === 'f');
    check('  "off" text shown, "on" text hidden', await evaluate(`document.querySelector('[data-alerts-details=off]').hidden === false && document.querySelector('[data-alerts-details=on]').hidden === true`));
    check('  confirmation toast', (await toasts()).some((t) => t.startsWith('ok: ')), JSON.stringify(await toasts()));
    check('  next click will turn it on (hidden field flipped)', (await evaluate(`document.querySelector('[data-alerts-switch] input[name=enabled]').value`)) === '1');
    check('  form not busy any more', (await evaluate(`document.querySelector('[data-alerts-switch]').getAttribute('aria-busy')`)) === 'false');
    await click('[data-alerts-switch] [role=switch]');
    check('click again: back on', (await waitFor(`document.querySelector('[data-alerts-switch] [role=switch]').getAttribute('aria-checked') === 'true'`)) && sql(`select alerts_enabled from servers where id = ${sid}`) === 't');

    console.log('--- server page: test email (POST, 200 then 429)');
    await evaluate(`document.querySelectorAll('.toast').forEach(t => t.remove())`);
    await click('[form=server-test-email]');
    check('sent: success toast, no reload', (await waitFor(`[...document.querySelectorAll('.toast')].some(t => t.textContent.includes('Test email sent'))`)) && (await noReload()), JSON.stringify(await toasts()));
    await click('[form=server-test-email]');
    check('at once again: error toast from the 429 answer', await waitFor(`[...document.querySelectorAll('.toast--error')].some(t => t.textContent.includes('wait a few seconds'))`), JSON.stringify(await toasts()));
    check('  error toast is an alert and stays (has a close button)', await evaluate(`(() => { const t = document.querySelector('.toast--error'); return t.getAttribute('role') === 'alert' && !!t.querySelector('.toast__close'); })()`));
    await click('.toast--error .toast__close');
    check('  close button removes it', await evaluate(`!document.querySelector('.toast--error')`));
    check('toast region is a polite live region', await evaluate(`document.querySelector('.toasts')?.getAttribute('aria-live') === 'polite'`));

    console.log('--- server page: live status (GET with fetch, every 30 s)');
    const badge = () => evaluate(`document.querySelector('[data-server-badge] .badge').textContent.trim()`);
    const before = await badge();
    // Wait for the worker to mark it down (30 s interval, threshold), then for the page's next poll
    let down = false;
    for (let i = 0; i < 90 && !down; i++) { down = sql(`select status from servers where id = ${sid}`) === 'down'; if (!down) await sleep(1000); }
    check('worker marked the server down', down);
    const updated = await waitFor(`document.querySelector('[data-server-badge] .badge').textContent.trim() === 'Down'`, 40000);
    check(`badge updated in place (${before} → Down) without a reload`, updated && (await noReload()), await badge());
    check('  last check line shows the failure', await evaluate(`(() => { const li = document.querySelector('[data-server-last-check]'); return li.classList.contains('text-down') && li.textContent.includes('500'); })()`));
    check('  current response shows the error', await evaluate(`document.querySelector('[data-server-response]').textContent.includes('500')`));
    check('  notice offers a reload (status changed since loading)', await evaluate(`!!document.querySelector('#status-changed button') && document.querySelector('#status-changed').getAttribute('role') === 'status'`));

    console.log('--- chart, overview, confirmations');
    // A few successful checks earlier today, so the response-time chart has points
    sql(`insert into checks (server_id, checked_at, is_up, response_ms, status_code) select ${sid}, now() - (n || ' minutes')::interval, true, 100 + n, 200 from generate_series(5, 60, 5) n`);
    await navigate(`/servers/${sid}?range=24h`);
    const tooltip = await evaluate(`(() => { const plot = document.querySelector('[data-chart-plot]'); if (!plot) return 'no chart'; const box = plot.getBoundingClientRect(); plot.dispatchEvent(new PointerEvent('pointermove', { clientX: box.left + box.width - 2, clientY: box.top + 5, bubbles: true })); return document.querySelector('[data-chart-tooltip]').hidden ? 'hidden' : document.querySelector('[data-chart-tooltip-value]').textContent; })()`);
    check('chart tooltip follows the pointer', tooltip !== 'hidden' && tooltip !== 'no chart', tooltip);
    await navigate('/');
    check('overview: filter button hidden (filters apply on change)', await evaluate(`[...document.querySelectorAll('[data-autosubmit-button]')].every(b => b.hidden)`));
    check('overview: live parts present for the 60 s refresh', await evaluate(`document.querySelectorAll('[data-live]').length > 0`));
    await navigate(`/servers/${sid}/edit`);
    check('delete asks first (data-confirm)', await evaluate(`(() => { let asked = false; window.confirm = () => { asked = true; return false; }; document.querySelector('[data-confirm]').click(); return asked; })()`));

    console.log('--- alert settings (POST with fetch, 422 and 200)');
    await navigate('/alert-settings');
    await mark();
    const save = '#alert-settings-form .settings-footer__actions button[type=submit]';
    await set('#recipient', 'not-an-email');
    await click(save);
    await sleep(200);
    check('client-side: invalid email stops the request', (await errorOf('recipient')) === 'Enter a valid email address.' && (await noReload()), await errorOf('recipient'));
    // Passes the browser's email check but not the server's: the 422 answer puts the message under the field
    await set('#recipient', 'someone@localhost');
    check('  browser accepts someone@localhost', (await errorOf('recipient')) === null);
    await click(save);
    const got422 = await waitFor(`!!document.getElementById('recipient-error')`, 5000);
    check('server says no (422): message under the field, error toast, no reload', got422 && (await noReload()) && (await toasts()).some((t) => t.startsWith('error: Check the highlighted fields')), `${await errorOf('recipient')} ${JSON.stringify(await toasts())}`);
    await set('#recipient', 'alerts.browser@example.com');
    await evaluate(`document.querySelectorAll('.toast').forEach(t => t.remove())`);
    await click(save);
    check('valid: saved toast, no reload', (await waitFor(`[...document.querySelectorAll('.toast')].some(t => t.textContent.includes('Alert settings saved'))`)) && (await noReload()));
    check('  saved in the database', sql(`select recipient_email from alert_settings a join users u on u.id = a.user_id where u.email = '${EMAIL}'`) === 'alerts.browser@example.com');
    check('  "test email to …" line shows the new address', (await evaluate(`document.querySelector('[data-recipient-email]').textContent`)) === 'alerts.browser@example.com');

    console.log('--- account page: file check before uploading');
    await navigate('/account');
    await mark();
    const { root } = await send('DOM.getDocument');
    const { nodeId } = await send('DOM.querySelector', { nodeId: root.nodeId, selector: '#avatar' });
    await send('DOM.setFileInputFiles', { nodeId, files: [join(ROOT, 'public', 'assets', 'user.svg')] });
    await evaluate(`document.getElementById('avatar').dispatchEvent(new Event('change', { bubbles: true }))`);
    check('svg chosen: "isn\'t a JPG, PNG or WebP" at once', (await errorOf('avatar'))?.includes('JPG, PNG or WebP'), await errorOf('avatar'));
    await click('.avatar-editor__form button[type=submit]');
    await sleep(200);
    check('  submit blocked, nothing uploaded', (await noReload()) && sql(`select coalesce(avatar, '') from users where email = '${EMAIL}'`) === '');

    console.log('--- Polish');
    await click('.topbar .language-switch button[value=pl]');
    await waitFor(`document.documentElement.lang === 'pl'`, 8000);
    await navigate('/alert-settings');
    await set('#recipient', '');
    await click(save);
    await sleep(200);
    check('client-side messages in Polish', (await errorOf('recipient'))?.startsWith('Wpisz adres'), await errorOf('recipient'));

    check('no JavaScript errors on any page', scriptErrors.length === 0, scriptErrors.join(' | '));
} catch (error) {
    console.log('FAIL (crashed)', error.message);
    fail++;
} finally {
    try { ws?.close(); } catch { /* already closed */ }
    browser.kill();
    await sleep(500);
    try { rmSync(profile, { recursive: true, force: true }); } catch { /* the browser may still hold a file */ }
    await cleanup();
    check('cleanup', sql(`select count(*) from users where email ilike '%.browser@example.com'`) === '0');
    console.log(`== ${pass} passed, ${fail} failed`);
    process.exitCode = fail > 0 ? 1 : 0;
}
