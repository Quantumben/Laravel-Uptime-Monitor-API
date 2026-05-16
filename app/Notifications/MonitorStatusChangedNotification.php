<?php

namespace App\Notifications;

use App\Enums\MonitorStatusEnum;
use App\Models\Monitor;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MonitorStatusChangedNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */

    public function __construct(public Monitor $monitor,public MonitorStatusEnum $previousStatus,public MonitorStatusEnum $newStatus) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $subject = $this->newStatus === MonitorStatusEnum::DOWN
            ? 'Monitor Down Alert'
            : 'Monitor Recovered Alert';

        return (new MailMessage)
            ->subject($subject)
            ->greeting('Uptime Monitor Alert')
            ->line("URL: {$this->monitor->url}")
            ->line("Previous status: {$this->previousStatus->value}")
            ->line("Current status: {$this->newStatus->value}")
            ->line("Last checked at: {$this->monitor->last_checked_at?->toDateTimeString()}");
    }
}