<?php

namespace Tests\Unit\Monitoring;

use App\Enums\MonitorStatus;
use App\Enums\MonitorType;
use App\Models\Monitor;
use App\Monitoring\Checkers\SslChecker;
use App\Monitoring\Support\SslCertificateReader;
use ArrayObject;
use Carbon\CarbonImmutable;
use RuntimeException;
use Tests\TestCase;

class SslCheckerTest extends TestCase
{
    private function monitor(string $target = 'example.com', int $warnDays = 14): Monitor
    {
        return (new Monitor)->forceFill([
            'type' => MonitorType::Ssl,
            'target' => $target,
            'timeout' => 5,
            'ssl_warn_days' => $warnDays,
            'verify_ssl' => true,
        ]);
    }

    private ArrayObject $calls;

    private function checker(CarbonImmutable|RuntimeException $outcome): SslChecker
    {
        $this->calls = new ArrayObject;

        $reader = new class($outcome, $this->calls) extends SslCertificateReader
        {
            public function __construct(private CarbonImmutable|RuntimeException $outcome, private ArrayObject $calls) {}

            public function expiresAt(string $host, int $port, int $timeoutSeconds, bool $verify = true): CarbonImmutable
            {
                $this->calls[] = [$host, $port];

                return $this->outcome instanceof RuntimeException ? throw $this->outcome : $this->outcome;
            }
        };

        return new SslChecker($reader);
    }

    public function test_valid_certificate_is_up(): void
    {
        $expires = CarbonImmutable::now()->addDays(60);

        $result = $this->checker($expires)->check($this->monitor());

        $this->assertSame(MonitorStatus::Up, $result->status);
        $this->assertTrue($expires->equalTo($result->sslExpiresAt));
        $this->assertSame([['example.com', 443]], $this->calls->getArrayCopy());
    }

    public function test_certificate_within_warn_days_is_degraded(): void
    {
        $result = $this->checker(CarbonImmutable::now()->addDays(5)->addHour())->check($this->monitor());

        $this->assertSame(MonitorStatus::Degraded, $result->status);
        $this->assertSame(5, SslChecker::daysLeft($result->sslExpiresAt));
    }

    public function test_expired_certificate_is_down(): void
    {
        $result = $this->checker(CarbonImmutable::now()->subDay())->check($this->monitor());

        $this->assertSame(MonitorStatus::Down, $result->status);
        $this->assertNotNull($result->sslExpiresAt);
    }

    public function test_handshake_failure_is_down(): void
    {
        $result = $this->checker(new RuntimeException('certificate verify failed'))->check($this->monitor());

        $this->assertSame(MonitorStatus::Down, $result->status);
        $this->assertStringContainsString('certificate verify failed', $result->message);
    }

    public function test_host_and_port_are_parsed_from_urls(): void
    {
        $this->checker(CarbonImmutable::now()->addDays(60))->check($this->monitor('https://example.com:8443/path'));

        $this->assertSame([['example.com', 8443]], $this->calls->getArrayCopy());
    }
}
