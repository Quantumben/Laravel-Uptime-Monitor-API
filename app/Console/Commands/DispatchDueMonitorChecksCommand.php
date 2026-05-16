<?php

namespace App\Console\Commands;

use App\Jobs\CheckMonitorJob;
use App\Models\Monitor;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('monitors:dispatch-due-checks')]
#[Description('Dispatch uptime checks for monitors that are due.')]
class DispatchDueMonitorChecksCommand extends Command
{
    public function handle(): int
    {
        Monitor::query()
            ->where(function ($query) {
                $query->whereNull('last_checked_at')
                    ->orWhereRaw(
                        "datetime(last_checked_at) <= datetime('now', '-' || check_interval || ' minutes')"
                    );
            })
            ->orderBy('id')
            ->chunkById(100, function ($monitors) {
                foreach ($monitors as $monitor) {
                    CheckMonitorJob::dispatch($monitor->id);
                }
            });

        return self::SUCCESS;
    }
}