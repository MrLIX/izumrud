<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Enums\NotificationStatus;
use App\Http\Controllers\Controller;
use App\Jobs\SendBookingNotification;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Просмотр заявок (не CRM): список, статус, повторная отправка уведомления. Основной интерфейс — Telegram. */
class BookingController extends Controller
{
    public function index(Request $request): View
    {
        $status = BookingStatus::tryFrom((string) $request->query('status'));
        $bookings = Booking::query()
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest('id')->paginate(30)->withQueryString();

        return view('admin.bookings.index', ['bookings' => $bookings, 'status' => $status]);
    }

    public function show(Booking $booking): View
    {
        return view('admin.bookings.show', ['booking' => $booking->load('statusHistory')]);
    }

    public function status(Request $request, Booking $booking, BookingService $service): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::enum(BookingStatus::class)]]);
        $changed = $service->changeStatus($booking, BookingStatus::from($data['status']), 'admin', (string) $request->user()->id, $request->user()->name);

        return back()->with('status', $changed ? 'Статус обновлён.' : 'Статус не изменён.');
    }

    public function resend(Booking $booking): RedirectResponse
    {
        if ($booking->telegram_message_id) {
            return back()->with('status', 'Уведомление уже доставлено.');
        }
        $booking->update(['notification_status' => NotificationStatus::Pending]);
        SendBookingNotification::dispatch($booking->id);

        return back()->with('status', 'Уведомление поставлено в очередь.');
    }
}
