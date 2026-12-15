<?php

namespace Tests\Feature\Monitoring;

use App\Enums\MonitorStatus;
use App\Enums\MonitorType;
use App\Models\Monitor;
use App\Monitoring\Checkers\TcpChecker;
use Tests\TestCase;

class TcpCheckerTest extends TestCase
{
    private function monitor(int $port): Monitor
    {
        return (new Monitor)->forceFill([
            'type' => MonitorType::Tcp,
            'target' => '127.0.0.1',
            'port' => $port,
            'timeout' => 2,
        ]);
    }

    public function test_open_port_is_up(): void
    {
        $server = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        $this->assertNotFalse($server, $errstr);
        $port = (int) substr(strrchr(stream_socket_get_name($server, false), ':'), 1);

        try {
            $result = (new TcpChecker)->check($this->monitor($port));
        } finally {
            fclose($server);
        }

        $this->assertSame(MonitorStatus::Up, $result->status);
        $this->assertNotNull($result->responseTimeMs);
    }

    public function test_closed_port_is_down(): void
    {
        // Grab a free port, then release it so nothing listens there.
        $server = stream_socket_server('tcp://127.0.0.1:0');
        $port = (int) substr(strrchr(stream_socket_get_name($server, false), ':'), 1);
        fclose($server);

        $result = (new TcpChecker)->check($this->monitor($port));

        $this->assertSame(MonitorStatus::Down, $result->status);
        $this->assertNotEmpty($result->message);
    }

    public function test_missing_port_is_down(): void
    {
        $monitor = (new Monitor)->forceFill(['type' => MonitorType::Tcp, 'target' => '127.0.0.1', 'timeout' => 1]);

        $this->assertSame(MonitorStatus::Down, (new TcpChecker)->check($monitor)->status);
    }
}
