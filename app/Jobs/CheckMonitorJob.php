<?php

namespace App\Jobs;

use App\Models\Monitor;
use App\Services\MonitorService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class CheckMonitorJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;
    public int $timeout = 30;

    public function __construct(public int $monitorId) {}

    public function handle(MonitorService $monitorService): void
    {
        $monitor = Monitor::query()->find($this->monitorId);

        if (! $monitor) {
            return;
        }

        $monitorService->checkMonitor($monitor);
    }
}