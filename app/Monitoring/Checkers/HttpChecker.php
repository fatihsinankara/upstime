<?php

namespace App\Monitoring\Checkers;

use App\Models\Monitor;
use App\Monitoring\CheckResult;
use App\Monitoring\Support\ConnectionError;
use App\Monitoring\Support\ExpectedStatus;
use App\Monitoring\Support\Messages;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

class HttpChecker implements Checker
{
    public function check(Monitor $monitor): CheckResult
    {
        if (blank($monitor->target)) {
            return CheckResult::down(Messages::get('errors.missing_target'));
        }

        $timeout = $this->timeout($monitor);
        $started = hrtime(true);

        try {
            $response = $this->request($monitor)->send($this->method($monitor), $monitor->target);
        } catch (ConnectionException $e) {
            return CheckResult::down(ConnectionError::describe($e->getMessage(), $timeout), $this->elapsedMs($started));
        } catch (Throwable $e) {
            return CheckResult::down(Messages::get('errors.unexpected', ['detail' => ConnectionError::clean($e->getMessage())]), $this->elapsedMs($started));
        }

        return $this->evaluate($monitor, $response, $this->elapsedMs($started));
    }

    /** Map the HTTP response to a result. Subclasses add extra assertions. */
    protected function evaluate(Monitor $monitor, Response $response, int $responseTimeMs): CheckResult
    {
        $expected = ExpectedStatus::parse($monitor->expected_status);
        $code = $response->status();

        if (! $expected->matches($code)) {
            return CheckResult::down(
                Messages::get('http.unexpected_status', ['code' => $code, 'expected' => (string) $expected]),
                $responseTimeMs,
                $code,
            );
        }

        return CheckResult::up(Messages::get('http.ok', ['code' => $code]), $responseTimeMs, $code);
    }

    protected function request(Monitor $monitor): PendingRequest
    {
        $timeout = $this->timeout($monitor);

        $request = Http::withUserAgent((string) config('upstime.checks.user_agent'))
            ->withHeaders($this->headers($monitor))
            ->timeout($timeout)
            ->connectTimeout($timeout);

        if (! $monitor->verify_ssl) {
            $request->withoutVerifying();
        }

        $request->withOptions([
            'allow_redirects' => $monitor->follow_redirects ? ['max' => 10] : false,
        ]);

        if (filled($monitor->body) && ! in_array($this->method($monitor), ['GET', 'HEAD'], true)) {
            $request->withBody((string) $monitor->body, $this->contentType($monitor));
        }

        return $request;
    }

    protected function method(Monitor $monitor): string
    {
        return strtoupper($monitor->method ?: 'GET');
    }

    protected function timeout(Monitor $monitor): int
    {
        return max(1, (int) ($monitor->timeout ?: config('upstime.checks.default_timeout', 10)));
    }

    /**
     * Accepts ["Name" => "value"], [["name" => "Name", "value" => "v"]] and ["Name: value"].
     *
     * @return array<string, string>
     */
    protected function headers(Monitor $monitor): array
    {
        $headers = [];

        foreach ((array) ($monitor->headers ?? []) as $key => $value) {
            if (is_array($value)) {
                $name = $value['name'] ?? $value['key'] ?? null;
                $value = $value['value'] ?? '';
            } elseif (is_int($key) && is_string($value) && str_contains($value, ':')) {
                [$name, $value] = array_map('trim', explode(':', $value, 2));
            } else {
                $name = $key;
            }

            if (is_string($name) && trim($name) !== '') {
                $headers[trim($name)] = (string) $value;
            }
        }

        return $headers;
    }

    protected function contentType(Monitor $monitor): string
    {
        foreach ($this->headers($monitor) as $name => $value) {
            if (strtolower($name) === 'content-type') {
                return $value;
            }
        }

        return json_validate((string) $monitor->body) ? 'application/json' : 'text/plain';
    }

    protected function elapsedMs(int $started): int
    {
        return (int) round((hrtime(true) - $started) / 1_000_000);
    }
}
