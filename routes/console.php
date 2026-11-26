<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('instagram:refresh')->hourly()->withoutOverlapping();
Schedule::command('telegram:channel-refresh')->everyThirtyMinutes()->withoutOverlapping();
Schedule::command('notifications:retry')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('privacy:prune')->dailyAt('04:00');
Schedule::command('queue:prune-failed --hours=720')->daily();
