<?php

namespace App\Models;

use App\Enums\MonitorStatusEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Monitor extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'status' => MonitorStatusEnum::class,
        'last_checked_at' => 'datetime',
        'uptime_percentage' => 'decimal:2',
        'check_interval' => 'integer',
        'threshold' => 'integer',
        'consecutive_failures' => 'integer',
    ];

    public function checks(): HasMany
    {
        return $this->hasMany(MonitorCheck::class);
    }
}