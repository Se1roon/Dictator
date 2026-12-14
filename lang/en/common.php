<?php

/**
 * Shared texts: formats, units, common controls. English is the fallback for every other language.
 */
return [
    'app.name' => 'Dictator',
    'app.page_title' => 'Dictator | {page}',
    'app.page_title_error' => 'Dictator | Error',

    'date.months_short' => ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
    'date.format.date' => '{month} {day}, {year}',
    'date.format.month_day' => '{month} {day}',
    'date.format.month_day_time' => '{month} {day}, {time}',
    'date.format.chart_point' => '{month} {day} · {time}',

    'number.decimal' => '.',
    'number.thousands' => ',',

    'time.just_now' => 'just now',
    'time.seconds_ago' => '{n}s ago',
    'time.minutes_ago' => '{n}m ago',
    'time.hours_ago' => '{n}h ago',
    'time.days_ago' => '{n}d ago',

    'duration.s' => '{n}s',
    'duration.m' => '{n}m',
    'duration.h' => '{n}h',
    'duration.d' => '{n}d',

    'checks.connected' => 'Connected',
    'checks.error.could_not_resolve_host' => 'Could not resolve host',
    'checks.error.connection_refused' => 'Connection refused',
    'checks.error.host_unreachable' => 'Host unreachable',
    'checks.error.network_unreachable' => 'Network unreachable',
    'checks.error.could_not_connect' => 'Could not connect',
    'checks.error.connection_timeout' => 'Connection timeout',
    'checks.error.tls_handshake_failed' => 'TLS handshake failed',
    'checks.error.too_many_redirects' => 'Too many redirects',
    'checks.error.empty_reply_from_server' => 'Empty reply from server',
    'checks.error.connection_reset' => 'Connection reset',
    'checks.error.tls_certificate_error' => 'TLS certificate error',
    'checks.error.check_failed' => 'Check failed',
    'checks.error.failed_with' => 'Check failed: {details}',

    'http.400' => 'Bad request',
    'http.401' => 'Unauthorized',
    'http.403' => 'Forbidden',
    'http.404' => 'Not found',
    'http.405' => 'Method not allowed',
    'http.408' => 'Request timeout',
    'http.410' => 'Gone',
    'http.429' => 'Too many requests',
    'http.500' => 'Internal server error',
    'http.501' => 'Not implemented',
    'http.502' => 'Bad gateway',
    'http.503' => 'Service unavailable',
    'http.504' => 'Gateway timeout',

    'theme.to_dark' => 'Switch to dark theme',
    'theme.to_light' => 'Switch to light theme',
    'password.show' => 'Show password',
    'password.hide' => 'Hide password',

    'language.label' => 'Language',
    'language.switch_to' => 'Switch language to {language}',

    'session.expired' => 'Your session has expired. Please try again.',
    'form.check_fields' => 'Check the highlighted fields.',
    
    // Texts scripts show on their own (views/_scriptMessages)
    'script.network_error' => 'Can’t reach the server. Check your connection and try again.',
    'script.server_error' => 'Something went wrong on our side. Please try again.',
    'script.status_changed' => 'The status of this server has changed since the page was loaded.',
    'script.reload' => 'Reload',
    'script.dismiss' => 'Dismiss',
    'script.required' => 'Fill in this field.',
    'script.invalid' => 'Check this value.',
];
