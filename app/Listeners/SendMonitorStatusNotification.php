<?php

namespace App\Listeners;

use App\Enums\MonitorStatus;
use App\Events\MonitorStatusChanged;
use App\Models\Monitor;
use App\Notifications\AlertMessage;
use App\Notifications\ChannelNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendMonitorStatusNotification implements ShouldQueue
{
    public function __construct(private ChannelNotifier $notifier) {}

    public function handle(MonitorStatusChanged $event): void
    {
        $monitor = $event->monitor;

        if (! $monitor->notify) {
            return;
        }

        if ($event->wentDown()) {
            $this->notifier->send(AlertMessage::down($monitor, $event->message));
        } elseif ($event->recovered()) {
            $this->notifier->send(AlertMessage::recovered($monitor, $this->downMinutes($monitor), null));
        }
    }

    /** Minutes the monitor was down, derived from the check history (null when unknown). */
    private function downMinutes(Monitor $monitor): ?int
    {
        $checks = $monitor->checks()->latest('checked_at')->limit(500)->get(['status', 'checked_at']);

        $start = null;
        $inDownStreak = false;

        foreach ($checks as $check) {
            if ($check->status === MonitorStatus::Down) {
                $inDownStreak = true;
                $start = $check->checked_at;
            } elseif ($inDownStreak) {
                break;
            }
        }

        return $start ? (int) max(0, $start->diffInMinutes(now(), true)) : null;
    }
}
