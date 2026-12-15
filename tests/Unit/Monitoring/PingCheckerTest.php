<?php

namespace Tests\Unit\Monitoring;

use App\Enums\MonitorStatus;
use App\Enums\MonitorType;
use App\Models\Monitor;
use App\Monitoring\Checkers\PingChecker;
use App\Monitoring\Support\Messages;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class PingCheckerTest extends TestCase
{
    private function monitor(string $target = 'example.com'): Monitor
    {
        return (new Monitor)->forceFill(['type' => MonitorType::Ping, 'target' => $target, 'timeout' => 3]);
    }

    public function test_linux_reply_is_up_with_parsed_latency(): void
    {
        Process::fake(['*' => Process::result(
            output: "PING example.com (93.184.216.34) 56(84) bytes of data.\n64 bytes from 93.184.216.34: icmp_seq=1 ttl=56 time=12.6 ms\n",
        )]);

        $result = (new PingChecker('Linux'))->check($this->monitor());

        $this->assertSame(MonitorStatus::Up, $result->status);
        $this->assertSame(13, $result->responseTimeMs);
        Process::assertRan(fn (PendingProcess $process) => $process->command === ['ping', '-c', '1', '-W', '3', 'example.com']);
    }

    public function test_windows_reply_is_up_and_uses_windows_flags(): void
    {
        Process::fake(['*' => Process::result(
            output: "Pinging example.com [93.184.216.34] with 32 bytes of data:\r\nReply from 93.184.216.34: bytes=32 time<1ms TTL=56\r\n",
        )]);

        $result = (new PingChecker('Windows'))->check($this->monitor('https://example.com/path'));

        $this->assertSame(MonitorStatus::Up, $result->status);
        $this->assertSame(1, $result->responseTimeMs);
        Process::assertRan(fn (PendingProcess $process) => $process->command === ['ping', '-n', '1', '-w', '3000', 'example.com']);
    }

    public function test_windows_unreachable_with_zero_exit_code_is_down(): void
    {
        Process::fake(['*' => Process::result(output: "Reply from 10.0.0.1: Destination host unreachable.\r\n")]);

        $result = (new PingChecker('Windows'))->check($this->monitor());

        $this->assertSame(MonitorStatus::Down, $result->status);
    }

    public function test_failed_ping_is_down(): void
    {
        Process::fake(['*' => Process::result(output: "1 packets transmitted, 0 received, 100% packet loss\n", exitCode: 1)]);

        $result = (new PingChecker('Linux'))->check($this->monitor());

        $this->assertSame(MonitorStatus::Down, $result->status);
        $this->assertStringContainsString('100% packet loss', $result->message);
    }

    public function test_missing_binary_is_reported(): void
    {
        Process::fake(['*' => Process::result(errorOutput: 'sh: 1: ping: not found', exitCode: 127)]);

        $result = (new PingChecker('Linux'))->check($this->monitor());

        $this->assertSame(MonitorStatus::Down, $result->status);
        $this->assertSame(Messages::get('ping.binary_missing', ['binary' => 'ping']), $result->message);
    }

    public function test_configured_binary_path_that_does_not_exist_is_reported_without_running(): void
    {
        Process::fake();
        config(['upstime.checks.ping_binary' => '/nope/does-not-exist/ping']);

        $result = (new PingChecker('Linux'))->check($this->monitor());

        $this->assertSame(MonitorStatus::Down, $result->status);
        Process::assertNothingRan();
    }

    public function test_disabled_process_execution_is_reported(): void
    {
        Process::fake();

        $checker = new class('Linux') extends PingChecker
        {
            protected function canRunProcesses(): bool
            {
                return false;
            }
        };

        $result = $checker->check($this->monitor());

        $this->assertSame(MonitorStatus::Down, $result->status);
        $this->assertSame(Messages::get('ping.unavailable'), $result->message);
        Process::assertNothingRan();
    }

    public function test_latency_parsing(): void
    {
        $this->assertSame(12, PingChecker::parseLatency('time=12.3 ms'));
        $this->assertSame(1, PingChecker::parseLatency('time<1ms'));
        $this->assertSame(8, PingChecker::parseLatency('bayt=32 süre=8ms TTL=117'));
        $this->assertNull(PingChecker::parseLatency('Request timed out.'));
    }
}
