<?php

namespace App\Models;

use App\Models\Concerns\UsesTimezoneTimestamps;
use Illuminate\Database\Eloquent\Model;

class InstagramPost extends Model
{
    use UsesTimezoneTimestamps;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'posted_at' => 'datetime',
            'fetched_at' => 'datetime',
        ];
    }

    public function toPublicArray(): array
    {
        return [
            'id' => $this->instagram_id,
            'type' => $this->media_type,
            'permalink' => $this->permalink,
            'caption' => $this->caption ? mb_strimwidth($this->caption, 0, 160, '…') : null,
            'image' => $this->image_path ? GalleryImage::mediaUrl($this->image_path) : null,
            'posted_at' => $this->posted_at?->toIso8601String(),
        ];
    }
}
