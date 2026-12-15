<?php

namespace App\Monitoring\Checkers;

use App\Models\Monitor;
use App\Monitoring\CheckResult;
use App\Monitoring\Support\ConnectionError;
use App\Monitoring\Support\Messages;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Throwable;

/**
 * ICMP check through the system "ping" binary (runs via the Process facade,
 * so tests can use Process::fake()).
 */
class PingChecker implements Checker
{
    /** Exit codes shells use for "command not found" (POSIX, Windows cmd). */
    private const NOT_FOUND_EXIT_CODES = [127, 9009];

    public function __construct(private readonly ?string $osFamily = null) {}

    public function check(Monitor $monitor): CheckResult
    {
        $host = $this->host($monitor);

        if ($host === '') {
            return CheckResult::down(Messages::get('errors.missing_target'));
        }

        if (! $this->canRunProcesses()) {
            return CheckResult::down(Messages::get('ping.unavailable'));
        }

        $binary = $this->binary();

        if ($this->isPath($binary) && ! is_file($binary)) {
            return CheckResult::down(Messages::get('ping.binary_missing', ['binary' => $binary]));
        }

        $timeout = max(1, (int) ($monitor->timeout ?: config('upstime.checks.default_timeout', 10)));
        $started = hrtime(true);

        try {
            $process = Process::timeout($timeout + 5)->run($this->command($binary, $host, $timeout));
        } catch (Throwable $e) {
            return CheckResult::down(Messages::get('ping.failed', ['detail' => ConnectionError::clean($e->getMessage())]));
        }

        $elapsed = (int) round((hrtime(true) - $started) / 1_000_000);
        $output = trim($process->output()."\n".$process->errorOutput());

        if (in_array($process->exitCode(), self::NOT_FOUND_EXIT_CODES, true) || $this->looksLikeMissingBinary($output)) {
            return CheckResult::down(Messages::get('ping.binary_missing', ['binary' => $binary]));
        }

        $latency = self::parseLatency($output);

        if (! $process->successful() || $latency === null && $this->isWindows()) {
            return CheckResult::down(Messages::get('ping.failed', ['detail' => $this->lastLine($output)]));
        }

        $latency ??= $elapsed;

        return CheckResult::up(Messages::get('ping.ok', ['ms' => $latency]), $latency);
    }

    /**
     * Build the ping command for the current OS.
     *
     * @return list<string>
     */
    public function command(string $binary, string $host, int $timeoutSeconds): array
    {
        return match ($this->osFamily()) {
            'Windows' => [$binary, '-n', '1', '-w', (string) ($timeoutSeconds * 1000), $host],
            'Darwin', 'BSD' => [$binary, '-c', '1', '-t', (string) $timeoutSeconds, $host],
            default => [$binary, '-c', '1', '-W', (string) $timeoutSeconds, $host],
        };
    }

    /** Extract the round trip time in ms from ping output ("time=12.3 ms", "time<1ms", "süre=12ms"). */
    public static function parseLatency(string $output): ?int
    {
        if (preg_match('/[=<]\s*(\d+(?:[.,]\d+)?)\s*ms/i', $output, $m)) {
            return max(1, (int) round((float) str_replace(',', '.', $m[1])));
        }

        return null;
    }

    protected function canRunProcesses(): bool
    {
        $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));

        return function_exists('proc_open') && ! in_array('proc_open', $disabled, true);
    }

    protected function binary(): string
    {
        return (string) (config('upstime.checks.ping_binary') ?: 'ping');
    }

    private function host(Monitor $monitor): string
    {
        $target = trim((string) $monitor->target);

        if (str_contains($target, '://')) {
            $target = (string) parse_url($target, PHP_URL_HOST);
        }

        return trim($target, '[]');
    }

    private function isPath(string $binary): bool
    {
        return str_contains($binary, '/') || str_contains($binary, '\\');
    }

    private function looksLikeMissingBinary(string $output): bool
    {
        return Str::contains(Str::lower($output), ['command not found', 'is not recognized as an internal', 'no such file or directory']);
    }

    private function lastLine(string $output): string
    {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', $output) ?: [])));

        return Str::limit($lines === [] ? '-' : end($lines), 200);
    }

    private function osFamily(): string
    {
        return $this->osFamily ?? PHP_OS_FAMILY;
    }

    private function isWindows(): bool
    {
        return $this->osFamily() === 'Windows';
    }
}
