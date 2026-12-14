// Client-side validation rules (public/scripts/modules/rules.js).
// Run: node --test "tests/js/*.test.mjs"     (Node 22+, no packages needed)
//  or: docker run --rm -v "${PWD}:/app" -w /app node:22-alpine node --test "tests/js/*.test.mjs"

import { describe, test } from 'node:test';
import assert from 'node:assert/strict';
import {
    characterCount,
    endpointProblem,
    fileProblem,
    isValidHost,
    passwordProblem,
} from '../../public/scripts/modules/rules.js';

describe('characterCount', () => {
    test('counts characters like mb_strlen(), not UTF-16 units', () => {
        assert.equal(characterCount('abc'), 3);
        assert.equal(characterCount('zażółć'), 6);
        assert.equal(characterCount('🔒🔒'), 2);
    });
});

describe('passwordProblem', () => {
    test('accepts a number and a symbol', () => {
        assert.equal(passwordProblem('correct-horse-7'), null);
        assert.equal(passwordProblem('Zażółć gęślą 1!'), null);
    });

    for (const [label, password] of [
        ['no number', 'correct-horse-battery'],
        ['no symbol', 'correcthorse7battery'],
        ['spaces are not symbols', 'correct horse 7 battery'],
        ['letters with accents are not symbols', 'zażółćgęślą7'],
    ]) {
        test(`refuses: ${label}`, () => {
            assert.equal(passwordProblem(password), 'needs_number_and_symbol');
        });
    }
});

describe('endpointProblem', () => {
    const accepted = [
        ['https', 'https://api.example.com/health'],
        ['https', 'api.example.com/health'],          // the server adds the scheme
        ['https', 'HTTPS://API.example.com'],          // scheme in capitals
        ['http', 'http://testtarget:8000/health'],    // Docker service name and port
        ['http', 'http://localhost'],
        ['http', 'http://192.168.1.10:8080/'],
        ['https', 'https://999.1.1.1/'],                 // the browser's URL parser refuses it; the server doesn't
        ['https', 'https://[2001:db8::1]/status'],
        ['tcp', 'db.example.com:5432'],
        ['tcp', 'testtarget:8000'],
        ['tcp', '10.0.0.5:22'],
        ['tcp', '[2001:db8::1]:5432'],
        ['tcp', 'localhost:65535'],
    ];

    for (const [protocol, endpoint] of accepted) {
        test(`accepts ${protocol} ${endpoint}`, () => {
            assert.equal(endpointProblem(endpoint, protocol), null);
        });
    }

    const refused = [
        ['https', 'http://api.example.com', 'invalid_https'],   // scheme doesn't match the protocol
        ['http', 'ftp://files.example.com', 'invalid_http'],
        ['https', 'https://exa mple.com', 'invalid_https'],
        ['https', 'https://', 'invalid_https'],
        ['https', 'https://bad_host.example.com', 'invalid_https'],
        ['https', 'https://-dash.example.com', 'invalid_https'],
        ['tcp', 'https://db.example.com:5432', 'tcp_scheme'],
        ['tcp', 'db.example.com', 'invalid_tcp'],               // no port
        ['tcp', 'db.example.com:', 'invalid_tcp'],
        ['tcp', 'db.example.com:abc', 'invalid_tcp'],
        ['tcp', 'db.example.com:0', 'port_range'],
        ['tcp', 'db.example.com:70000', 'port_range'],
        ['tcp', 'bad_host:5432', 'invalid_tcp'],
    ];

    for (const [protocol, endpoint, problem] of refused) {
        test(`refuses ${protocol} ${endpoint} (${problem})`, () => {
            assert.equal(endpointProblem(endpoint, protocol), problem);
        });
    }
});

describe('isValidHost', () => {
    test('IP addresses and host names', () => {
        for (const host of ['127.0.0.1', '::1', 'example.com', 'a.b.c.example.co.uk', 'xn--zca.pl', 'example.com.'])
            assert.equal(isValidHost(host), true, host);
    });

    test('anything else', () => {
        for (const host of ['', 'under_score.com', '-start.com', 'end-.com', 'two..dots.com', 'a'.repeat(64) + '.com'])
            assert.equal(isValidHost(host), false, host);
    });
});

describe('fileProblem', () => {
    const accept = '.jpg,.jpeg,.png,.webp';
    const limit = 5 * 1024 * 1024;

    test('accepts a picture under the limit, extension in any case', () => {
        assert.equal(fileProblem({ name: 'me.PNG', size: 1000 }, accept, limit), null);
        assert.equal(fileProblem({ name: 'holiday.jpeg', size: limit }, accept, limit), null);
    });

    test('refuses other extensions', () => {
        for (const name of ['me.gif', 'me.svg', 'shell.php', 'me.png.php', 'me'])
            assert.equal(fileProblem({ name, size: 1000 }, accept, limit), 'type', name);
    });

    test('refuses a file over the limit', () => {
        assert.equal(fileProblem({ name: 'big.jpg', size: limit + 1 }, accept, limit), 'too_large');
    });
});
