<?php

namespace App\Monitoring\Support;

use Illuminate\Support\Str;

/**
 * Turns low level network errors (cURL, socket) into short readable messages.
 */
final class ConnectionError
{
    public static function describe(string $error, int $timeoutSeconds): string
    {
        $detail = self::clean($error);
        $lower = Str::lower($error);

        return match (true) {
            preg_match('/curl error (6|3):/i', $error) === 1,
            Str::contains($lower, ['could not resolve', 'name or service not known', 'getaddrinfo', 'no such host', 'php_network_getaddresses']) => Messages::get('errors.dns'),
            preg_match('/curl error 28:/i', $error) === 1,
            Str::contains($lower, ['timed out', 'timeout']) => Messages::get('errors.timeout', ['seconds' => $timeoutSeconds]),
            preg_match('/curl error 7:/i', $error) === 1,
            Str::contains($lower, ['connection refused', 'actively refused', 'no connection could be made']) => Messages::get('errors.refused'),
            preg_match('/curl error (35|51|58|60):/i', $error) === 1,
            Str::contains($lower, ['ssl', 'certificate', 'tls']) => Messages::get('errors.ssl', ['detail' => $detail]),
            default => Messages::get('errors.connection', ['detail' => $detail]),
        };
    }

    /** Strip cURL boilerplate like "cURL error 7: ... (see https://curl.haxx.se/...)" and the request URL suffix. */
    public static function clean(string $error): string
    {
        $error = preg_replace('/\s*\(see https?:\/\/[^)]*\)/i', '', $error) ?? $error;
        $error = preg_replace('/^cURL error \d+:\s*/i', '', $error) ?? $error;
        $error = preg_replace('/\s+for https?:\/\/\S+$/i', '', $error) ?? $error;

        return Str::limit(trim($error), 250);
    }
}
