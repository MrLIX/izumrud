<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\NotificationStatus;
use App\Models\Concerns\HasStatusHistory;
use App\Models\Concerns\UsesTimezoneTimestamps;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    use HasFactory, HasStatusHistory, UsesTimezoneTimestamps;

    protected $guarded = ['id'];

    protected $hidden = ['phone', 'idempotency_key'];

    protected function casts(): array
    {
        return [
            'check_in' => 'date',
            'check_out' => 'date',
            'status' => BookingStatus::class,
            'notification_status' => NotificationStatus::class,
            'consent_at' => 'datetime',
            'notified_at' => 'datetime',
            'anonymized_at' => 'datetime',
        ];
    }

    public function nights(): int
    {
        return (int) $this->check_in->diffInDays($this->check_out);
    }
}
