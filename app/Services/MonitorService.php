<?php

namespace App\Services;

use App\Enums\MonitorStatusEnum;
use App\Models\Monitor;
use App\Models\MonitorCheck;
use App\Notifications\MonitorStatusChangedNotification;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

class MonitorService
{
    public function createMonitor(array $data): Monitor
    {
        return Monitor::create([
            'url' => $data['url'],
            'check_interval' => $data['check_interval'] ?? 5,
            'threshold' => $data['threshold'] ?? 3,
            'status' => MonitorStatusEnum::PENDING,
            'last_checked_at' => null,
            'uptime_percentage' => null,
        ]);
    }

    public function checkMonitor(Monitor $monitor): MonitorCheck
    {
        $checkedAt = now();

        $statusCode = 0;
        $responseTimeMs = null;
        $isUp = false;

        try {
            $startedAt = microtime(true);

            $response = Http::timeout(10)
                ->connectTimeout(5)
                ->get($monitor->url);

            $responseTimeMs = (int) round((microtime(true) - $startedAt) * 1000);

            $statusCode = $response->status();

            $isUp = $statusCode >= 200 && $statusCode < 400;
        } catch (ConnectionException $exception) {
            $statusCode = 0;
            $responseTimeMs = null;
            $isUp = false;
        } catch (\Throwable $exception) {
            $statusCode = 0;
            $responseTimeMs = null;
            $isUp = false;
        }

        $check = MonitorCheck::create([
            'monitor_id' => $monitor->id,
            'status_code' => $statusCode,
            'response_time_ms' => $responseTimeMs,
            'is_up' => $isUp,
            'checked_at' => $checkedAt,
        ]);

        $this->updateMonitorStatus($monitor->fresh(), $isUp, $checkedAt);

        return $check;
    }

    private function updateMonitorStatus(Monitor $monitor, bool $isUp, $checkedAt): void
    {
        $previousStatus = $monitor->status;

        if ($isUp) {
            $monitor->consecutive_failures = 0;
            $monitor->status = MonitorStatusEnum::UP;
        } else {
            $monitor->consecutive_failures += 1;

            if ($monitor->consecutive_failures >= $monitor->threshold) {
                $monitor->status = MonitorStatusEnum::DOWN;
            }
        }

        $monitor->last_checked_at = $checkedAt;
        $monitor->uptime_percentage = $this->calculateUptimePercentage($monitor);

        $monitor->save();

        $this->sendStatusNotificationIfNeeded($monitor, $previousStatus);
    }

    private function calculateUptimePercentage(Monitor $monitor): float
    {
        $totalChecks = $monitor->checks()->count();

        if ($totalChecks === 0) {
            return 0;
        }

        $upChecks = $monitor->checks()
            ->where('is_up', true)
            ->count();

        return round(($upChecks / $totalChecks) * 100, 2);
    }

    private function sendStatusNotificationIfNeeded(Monitor $monitor, MonitorStatusEnum $previousStatus): void
    {
        $newStatus = $monitor->status;

        if ($previousStatus === $newStatus) {
            return;
        }

        if ($newStatus === MonitorStatusEnum::DOWN || $previousStatus === MonitorStatusEnum::DOWN) {
            Notification::route('mail', config('uptime.notifications.email'))
                ->notify(new MonitorStatusChangedNotification($monitor, $previousStatus, $newStatus));
        }
    }
}