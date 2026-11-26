<?php

namespace App\Models\Concerns;

use App\Models\StatusHistory;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasStatusHistory
{
    public function statusHistory(): MorphMany
    {
        return $this->morphMany(StatusHistory::class, 'subject')->latest('id');
    }

    public function recordStatusChange(?string $from, string $to, string $actorType, ?string $actorId = null, ?string $actorName = null): void
    {
        $this->statusHistory()->create([
            'from_status' => $from,
            'to_status' => $to,
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'actor_name' => $actorName ? mb_substr($actorName, 0, 150) : null,
        ]);
    }
}
