<?php

/**
 * Fake server for trying out monitoring (development only). Inside Docker: http://testtarget:8000
 * From your browser: http://localhost:8081
 *
 *   /health            answers according to the current mode (start: up)
 *   /mode/up           200 OK
 *   /mode/down         503 Service Unavailable
 *   /mode/slow         waits 3 seconds, then 200
 *   /mode/timeout      waits 35 seconds (longer than the 30 s check timeout)
 *   /mode              shows the current mode
 *
 *   /health/{name}, /mode/{name}/{mode}, /mode/{name}
 *                      the same with a separate switch per name (letters, digits, - and _), so
 *                      automated tests can use e.g. /health/tests without affecting /health
 *   /status/{code}     answers with that HTTP status, e.g. /status/500
 *   /delay/{seconds}   waits up to 60 seconds, then 200
 *   /redirect/{n}      redirects n times, then 200; /redirect/loop redirects forever
 *   /big               a 5 MiB response
 */

declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$modes = ['up', 'down', 'slow', 'timeout'];

## ? One switch for /health, and one per name for /health/{name}
$modeFile = static fn (?string $name): string =>
    sys_get_temp_dir() . '/testtarget-mode' . ($name !== null ? '-' . $name : '');
$readMode = static fn (?string $name): string =>
    is_file($modeFile($name)) ? trim((string) file_get_contents($modeFile($name))) : 'up';

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');

if (preg_match('~^/mode(?:/([\w-]{1,40}))?/(\w+)$~', $path, $m) && in_array($m[2], $modes, true)) {
    $name = $m[1] !== '' ? $m[1] : null;
    file_put_contents($modeFile($name), $m[2]);
    echo 'Mode set to ' . $m[2] . '. ' . ($name !== null ? '/health/' . $name : '/health') . " now follows it.\n";
    return;
}

if (preg_match('~^/mode(?:/([\w-]{1,40}))?$~', $path, $m)) {
    echo $readMode(($m[1] ?? '') !== '' ? $m[1] : null) . "\n";
    return;
}

if (preg_match('~^/health(?:/([\w-]{1,40}))?$~', $path, $m)) {
    $mode = $readMode(($m[1] ?? '') !== '' ? $m[1] : null);

    match ($mode) {
        'down' => http_response_code(503),
        'slow' => sleep(3),
        'timeout' => sleep(35),
        default => null,
    };

    echo $mode === 'down' ? "Service unavailable\n" : "OK\n";
    return;
}

if (preg_match('~^/status/(\d{3})$~', $path, $m)) {
    http_response_code((int) $m[1]);
    echo "Status {$m[1]}\n";
    return;
}

if (preg_match('~^/delay/(\d+)$~', $path, $m)) {
    sleep(min((int) $m[1], 60));
    echo "OK after {$m[1]} s\n";
    return;
}

if (preg_match('~^/redirect/(\d+|loop)$~', $path, $m)) {
    if ($m[1] === 'loop' || (int) $m[1] > 0) {
        header('Location: /redirect/' . ($m[1] === 'loop' ? 'loop' : (int) $m[1] - 1), true, 302);
        return;
    }

    echo "OK after redirects\n";
    return;
}

if ($path === '/big') {
    echo str_repeat('x', 5 * 1024 * 1024);
    return;
}

http_response_code(404);
echo "Not found. See docker/testtarget/server.php for the available paths.\n";
