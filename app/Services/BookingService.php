<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\NotificationStatus;
use App\Jobs\RefreshTelegramMessage;
use App\Jobs\SendBookingNotification;
use App\Models\Booking;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Throwable;

class BookingService
{
    /**
     * Создаёт заявку. Повтор с тем же idempotency_key или та же заявка (телефон + даты)
     * за короткое окно возвращают существующую запись вместо дубля.
     *
     * @return array{0: Booking, 1: bool} [заявка, создана ли сейчас]
     */
    public function create(array $data): array
    {
        if ($existing = Booking::where('idempotency_key', $data['idempotency_key'])->first()) {
            return [$existing, false];
        }

        $duplicate = Booking::where('phone', $data['phone'])
            ->whereDate('check_in', $data['check_in'])
            ->whereDate('check_out', $data['check_out'])
            ->where('created_at', '>=', now()->subMinutes(config('izumrud.booking.duplicate_window_minutes')))
            ->first();
        if ($duplicate) {
            return [$duplicate, false];
        }

        try {
            $booking = DB::transaction(function () use ($data) {
                $booking = Booking::create([
                    ...$data,
                    'status' => BookingStatus::New,
                    'notification_status' => NotificationStatus::Pending,
                    'consent_at' => now(),
                ]);
                $booking->recordStatusChange(null, BookingStatus::New->value, 'system', null, 'Сайт');

                return $booking;
            });
        } catch (QueryException $e) {
            // Гонка двух одинаковых запросов: уникальный индекс idempotency_key.
            if ($existing = Booking::where('idempotency_key', $data['idempotency_key'])->first()) {
                return [$existing, false];
            }
            throw $e;
        }

        // Уведомление ставится в очередь только после коммита. Любая ошибка доставки
        // (даже при синхронной очереди) не влияет на ответ: заявка уже сохранена,
        // недоставленные уведомления повторно отправляет `notifications:retry`.
        try {
            SendBookingNotification::dispatch($booking->id);
        } catch (Throwable $e) {
            report($e);
        }

        return [$booking, true];
    }

    /**
     * Смена статуса с журналом. Возвращает false, если статус уже такой или переход запрещён
     * (повторный callback не меняет данные повторно).
     */
    public function changeStatus(Booking $booking, BookingStatus $to, string $actorType, ?string $actorId, ?string $actorName, bool $refreshTelegram = true): bool
    {
        return DB::transaction(function () use ($booking, $to, $actorType, $actorId, $actorName, $refreshTelegram) {
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->first();
            if (! $locked || $locked->status === $to || ! $locked->status->canTransitionTo($to)) {
                return false;
            }

            $from = $locked->status;
            $locked->update(['status' => $to]);
            $locked->recordStatusChange($from->value, $to->value, $actorType, $actorId, $actorName);
            $booking->setRawAttributes($locked->getAttributes(), true);

            if ($refreshTelegram) {
                RefreshTelegramMessage::dispatch('booking', $locked->id);
            }

            return true;
        });
    }
}
