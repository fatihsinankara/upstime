<?php

namespace App\Monitoring\Support;

use Carbon\CarbonImmutable;
use RuntimeException;

/**
 * Performs a TLS handshake and returns the peer certificate's expiry date.
 * Kept separate from the checker so tests can swap it for a fake.
 */
class SslCertificateReader
{
    /**
     * @throws RuntimeException when the handshake fails or the certificate can't be parsed
     */
    public function expiresAt(string $host, int $port, int $timeoutSeconds, bool $verify = true): CarbonImmutable
    {
        $context = stream_context_create(['ssl' => [
            'capture_peer_cert' => true,
            'verify_peer' => $verify,
            'verify_peer_name' => $verify,
            'allow_self_signed' => ! $verify,
            'SNI_enabled' => true,
            'peer_name' => $host,
        ]]);

        $warnings = [];
        set_error_handler(function (int $severity, string $message) use (&$warnings) {
            $warnings[] = preg_replace('/^stream_socket_client\(\):\s*/', '', $message);

            return true;
        });

        try {
            $client = stream_socket_client(
                'ssl://'.Target::formatHost($host).':'.$port,
                $errno,
                $errstr,
                $timeoutSeconds,
                STREAM_CLIENT_CONNECT,
                $context,
            );
        } finally {
            restore_error_handler();
        }

        if ($client === false) {
            $detail = array_filter([trim((string) $errstr), ...$warnings]);

            throw new RuntimeException(implode(' ', array_unique($detail)) ?: 'TLS handshake failed');
        }

        $certificate = stream_context_get_params($client)['options']['ssl']['peer_certificate'] ?? null;
        fclose($client);

        $parsed = $certificate ? openssl_x509_parse($certificate) : false;

        if (! is_array($parsed) || ! isset($parsed['validTo_time_t'])) {
            throw new RuntimeException('Unable to parse the peer certificate');
        }

        return CarbonImmutable::createFromTimestamp((int) $parsed['validTo_time_t']);
    }
}
