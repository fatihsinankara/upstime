<?php

namespace App\Monitoring\Support;

use App\Models\Monitor;

/**
 * Extracts host/port from a monitor target that may be "host", "host:port",
 * "[::1]:443" or a full URL.
 */
final class Target
{
    /**
     * @return array{0: string, 1: int|null}
     */
    public static function hostAndPort(Monitor $monitor, ?int $defaultPort = null): array
    {
        $target = trim((string) $monitor->target);
        $host = $target;
        $port = null;

        if (str_contains($target, '://')) {
            $parts = parse_url($target) ?: [];
            $host = (string) ($parts['host'] ?? '');
            $port = isset($parts['port']) ? (int) $parts['port'] : null;
            $defaultPort ??= ($parts['scheme'] ?? null) === 'http' ? 80 : null;
        } elseif (preg_match('/^\[(.+)\](?::(\d+))?$/', $target, $m)) {
            $host = $m[1];
            $port = isset($m[2]) ? (int) $m[2] : null;
        } elseif (substr_count($target, ':') === 1) {
            [$host, $maybePort] = explode(':', $target, 2);
            $port = ctype_digit($maybePort) ? (int) $maybePort : null;
        }

        $host = trim($host, '[] /');
        $port = $monitor->port ?: $port ?: $defaultPort;

        return [$host, $port ? (int) $port : null];
    }

    /** Wrap IPv6 literals in brackets for socket URIs. */
    public static function formatHost(string $host): string
    {
        return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) ? '['.$host.']' : $host;
    }
}
