<?php

namespace App\Console\Commands;

use App\Models\Booking;
use Illuminate\Console\Command;

/** Обезличивание старых заявок по сроку хранения (PERSONAL_DATA_RETENTION_MONTHS). */
class PrunePersonalData extends Command
{
    protected $signature = 'privacy:prune';

    protected $description = 'Обезличить контактные данные заявок старше срока хранения';

    public function handle(): int
    {
        $months = (int) config('izumrud.privacy.retention_months');
        if ($months <= 0) {
            return self::SUCCESS;
        }

        $n = Booking::whereNull('anonymized_at')
            ->where('check_out', '<', now()->subMonths($months)->toDateString())
            ->update(['name' => '—', 'phone' => '', 'referrer' => null, 'anonymized_at' => now()]);

        $this->info("Обезличено заявок: {$n}");

        return self::SUCCESS;
    }
}
