<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/models/Server.php';
require_once __DIR__ . '/CheckResult.php';

/**
 * How one server is checked, as a curl handle (so many checks can run in parallel with curl_multi):
 *
 * - HTTP/HTTPS: GET the endpoint, following up to 5 redirects. Any 2xx answer is "up".
 * - TCP: only open a connection to host:port (CURLOPT_CONNECT_ONLY). Connecting is "up".
 *
 * The response time is the whole request for HTTP(S) and the time to connect for TCP.
 */
final class Checker
{
    private const USER_AGENT = 'DictatorUptimeMonitor/1.0';
    private const MAX_REDIRECTS = 5;
    private const MAX_BODY_BYTES = 1024 * 1024; ## ? Stop downloading after 1 MiB; only the status matters

    public static function createHandle(Server $server): CurlHandle
    {
        $handle = curl_init();

        $options = [
            CURLOPT_TIMEOUT => $server->timeoutSeconds,
            CURLOPT_CONNECTTIMEOUT => $server->timeoutSeconds,
            CURLOPT_NOSIGNAL => true,
            CURLOPT_PROXY => '', ## ? Ignore any proxy from the environment: check the server directly
        ];

        if ($server->isHttp()) {
            $downloaded = 0;

            $options += [
                CURLOPT_URL => $server->endpoint,
                CURLOPT_HTTPGET => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => self::MAX_REDIRECTS,
                CURLOPT_PROTOCOLS_STR => 'http,https',
                CURLOPT_REDIR_PROTOCOLS_STR => 'http,https', ## ? A redirect can't lead to file://, ftp://, ...
                CURLOPT_USERAGENT => self::USER_AGENT,
                CURLOPT_HTTPHEADER => ['Accept: */*', 'Cache-Control: no-cache'],
                CURLOPT_ENCODING => '', ## ? Accept any compression curl supports
                CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$downloaded): int {
                    $downloaded += strlen($chunk);

                    return $downloaded > self::MAX_BODY_BYTES ? 0 : strlen($chunk); ## ? 0 stops the download
                },
            ];
        } else {
            $options += [
                CURLOPT_URL => 'http://' . $server->endpoint . '/', ## ? host:port, IPv6 as [::1]:port
                CURLOPT_CONNECT_ONLY => true,
            ];
        }

        curl_setopt_array($handle, $options);

        return $handle;
    }

    /**
     * Turns a finished handle into a result. $curlCode is the CURLE_* code from curl_multi_info_read().
     */
    public static function result(Server $server, CurlHandle $handle, int $curlCode): CheckResult
    {
        if (!$server->isHttp()) {
            return $curlCode === CURLE_OK
                ? CheckResult::up(self::milliseconds(curl_getinfo($handle, CURLINFO_CONNECT_TIME)))
                : CheckResult::down(self::describeError($handle, $curlCode));
        }

        $statusCode = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $responseMs = self::milliseconds(curl_getinfo($handle, CURLINFO_TOTAL_TIME));

        ## ? A write error after a status arrived means we stopped a large download on purpose
        $gotResponse = $curlCode === CURLE_OK || ($curlCode === CURLE_WRITE_ERROR && $statusCode > 0);

        if (!$gotResponse)
            return CheckResult::down(self::describeError($handle, $curlCode));

        return $statusCode >= 200 && $statusCode < 300
            ? CheckResult::up($responseMs, $statusCode)
            : CheckResult::down('HTTP ' . $statusCode, $responseMs, $statusCode);
    }

    private static function describeError(CurlHandle $handle, int $curlCode): string
    {
        $details = curl_error($handle);

        return match ($curlCode) {
            6 => 'Could not resolve host',                                   ## ? CURLE_COULDNT_RESOLVE_HOST
            7 => match (curl_getinfo($handle, CURLINFO_OS_ERRNO)) {          ## ? CURLE_COULDNT_CONNECT: ask the OS why
                111 => 'Connection refused',                                 ## ? ECONNREFUSED: nothing listens on the port
                113 => 'Host unreachable',                                   ## ? EHOSTUNREACH
                101 => 'Network unreachable',                                ## ? ENETUNREACH
                default => 'Could not connect',
            },
            28 => 'Connection timeout',                                      ## ? CURLE_OPERATION_TIMEDOUT
            35 => 'TLS handshake failed',                                    ## ? CURLE_SSL_CONNECT_ERROR
            47 => 'Too many redirects',                                      ## ? CURLE_TOO_MANY_REDIRECTS
            52 => 'Empty reply from server',                                 ## ? CURLE_GOT_NOTHING
            56 => 'Connection reset',                                        ## ? CURLE_RECV_ERROR
            58, 59, 60, 77, 83 => 'TLS certificate error',                   ## ? certificate problems
            default => 'Check failed: ' . ($details !== '' ? $details : curl_strerror($curlCode)),
        };
    }

    private static function milliseconds(float $seconds): int
    {
        return (int) round($seconds * 1000);
    }
}
