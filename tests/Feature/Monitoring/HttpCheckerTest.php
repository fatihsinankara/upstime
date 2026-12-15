<?php

namespace Tests\Feature\Monitoring;

use App\Enums\KeywordMode;
use App\Enums\MonitorStatus;
use App\Enums\MonitorType;
use App\Models\Monitor;
use App\Monitoring\Checkers\HttpChecker;
use App\Monitoring\Checkers\KeywordChecker;
use App\Monitoring\Support\Messages;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HttpCheckerTest extends TestCase
{
    private function monitor(array $attributes = []): Monitor
    {
        return (new Monitor)->forceFill(array_merge([
            'type' => MonitorType::Http,
            'target' => 'https://example.test/health',
            'method' => 'GET',
            'expected_status' => '200-299',
            'timeout' => 5,
            'verify_ssl' => true,
            'follow_redirects' => true,
        ], $attributes));
    }

    public function test_expected_status_is_up(): void
    {
        Http::fake(['example.test/*' => Http::response('ok', 204)]);

        $result = app(HttpChecker::class)->check($this->monitor());

        $this->assertSame(MonitorStatus::Up, $result->status);
        $this->assertSame(204, $result->statusCode);
        $this->assertNotNull($result->responseTimeMs);
    }

    public function test_unexpected_status_is_down(): void
    {
        Http::fake(['example.test/*' => Http::response('boom', 500)]);

        $result = app(HttpChecker::class)->check($this->monitor());

        $this->assertSame(MonitorStatus::Down, $result->status);
        $this->assertSame(500, $result->statusCode);
        $this->assertSame(Messages::get('http.unexpected_status', ['code' => 500, 'expected' => '200-299']), $result->message);
    }

    public function test_status_lists_are_supported(): void
    {
        Http::fake(['example.test/*' => Http::response('', 301)]);

        $result = app(HttpChecker::class)->check($this->monitor(['expected_status' => '200,301,302', 'follow_redirects' => false]));

        $this->assertSame(MonitorStatus::Up, $result->status);
    }

    public function test_connection_errors_are_down_with_readable_message(): void
    {
        Http::fake(fn () => throw new ConnectionException('cURL error 6: Could not resolve host: example.test (see https://curl.haxx.se/libcurl/c/libcurl-errors.html) for https://example.test/health'));

        $result = app(HttpChecker::class)->check($this->monitor());

        $this->assertSame(MonitorStatus::Down, $result->status);
        $this->assertSame(Messages::get('errors.dns'), $result->message);
    }

    public function test_timeouts_are_described(): void
    {
        Http::fake(fn () => throw new ConnectionException('cURL error 28: Operation timed out after 5001 milliseconds'));

        $result = app(HttpChecker::class)->check($this->monitor());

        $this->assertSame(Messages::get('errors.timeout', ['seconds' => 5]), $result->message);
    }

    public function test_method_headers_body_and_user_agent_are_sent(): void
    {
        Http::fake(['*' => Http::response('ok')]);
        config(['upstime.checks.user_agent' => 'UpstimeTest/1.0']);

        app(HttpChecker::class)->check($this->monitor([
            'method' => 'post',
            'headers' => ['X-Token' => 'secret', ['name' => 'X-Other', 'value' => '1']],
            'body' => '{"ping":true}',
        ]));

        Http::assertSent(fn (Request $request) => $request->method() === 'POST'
            && $request->header('X-Token') === ['secret']
            && $request->header('X-Other') === ['1']
            && $request->header('User-Agent') === ['UpstimeTest/1.0']
            && $request->header('Content-Type') === ['application/json']
            && $request->body() === '{"ping":true}');
    }

    public function test_keyword_contains(): void
    {
        Http::fake(['*' => Http::response('<html>Status: ALL GOOD</html>')]);
        $checker = app(KeywordChecker::class);

        $this->assertSame(MonitorStatus::Up, $checker->check($this->monitor(['keyword' => 'all good']))->status);
        $this->assertSame(MonitorStatus::Down, $checker->check($this->monitor(['keyword' => 'maintenance']))->status);
    }

    public function test_keyword_not_contains(): void
    {
        Http::fake(['*' => Http::response('Fatal error occurred')]);
        $checker = app(KeywordChecker::class);

        $down = $checker->check($this->monitor(['keyword' => 'FATAL ERROR', 'keyword_mode' => KeywordMode::NotContains]));
        $up = $checker->check($this->monitor(['keyword' => 'exception', 'keyword_mode' => KeywordMode::NotContains]));

        $this->assertSame(MonitorStatus::Down, $down->status);
        $this->assertSame(MonitorStatus::Up, $up->status);
    }

    public function test_keyword_check_still_requires_expected_status(): void
    {
        Http::fake(['*' => Http::response('all good', 503)]);

        $result = app(KeywordChecker::class)->check($this->monitor(['keyword' => 'all good']));

        $this->assertSame(MonitorStatus::Down, $result->status);
        $this->assertSame(503, $result->statusCode);
    }
}
