<?php

namespace App\Models\Concerns;

/** Колонки timestamptz: сохраняем смещение, чтобы PostgreSQL корректно хранил момент времени. */
trait UsesTimezoneTimestamps
{
    public function getDateFormat(): string
    {
        return 'Y-m-d H:i:sP';
    }
}
