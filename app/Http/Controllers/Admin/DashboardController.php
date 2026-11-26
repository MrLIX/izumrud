<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Enums\NotificationStatus;
use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Review;
use App\Services\InstagramService;
use App\Services\Telegram\TelegramClient;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(TelegramClient $telegram, InstagramService $instagram): View
    {
        return view('admin.dashboard', [
            'newBookings' => Booking::where('status', BookingStatus::New)->count(),
            'pendingReviews' => Review::where('status', ReviewStatus::Pending)->count(),
            'failedNotifications' => Booking::whereIn('notification_status', [NotificationStatus::Failed, NotificationStatus::Skipped])->count()
                + Review::whereIn('notification_status', [NotificationStatus::Failed])->count(),
            'failedJobs' => DB::table('failed_jobs')->count(),
            'telegramConfigured' => $telegram->isConfigured(),
            'instagramConfigured' => $instagram->isConfigured(),
            'latest' => Booking::latest('id')->limit(8)->get(),
        ]);
    }
}
