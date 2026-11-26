<?php

namespace App\Services\Telegram;

use App\Enums\BookingStatus;
use App\Enums\ReviewStatus;
use App\Models\Booking;
use App\Models\Review;
use App\Support\Phone;

/** Тексты и клавиатуры сообщений владельцу (HTML parse mode, всё пользовательское экранируется). */
class MessageFormatter
{
    public function booking(Booking $b): string
    {
        $e = [TelegramClient::class, 'escape'];
        $nights = $b->nights();
        $lines = [
            "🏡 <b>IZUMRUD — Новая заявка #{$b->id}</b>",
            '',
            '👤 Имя: '.$e($b->name),
            '📱 Телефон: <a href="tel:'.$e($b->phone).'">'.$e(Phone::format($b->phone)).'</a>',
            '📅 Заезд: '.$b->check_in->format('d.m.Y'),
            '📅 Выезд: '.$b->check_out->format('d.m.Y'),
            "🌙 Количество ночей: {$nights}",
            '🌐 Язык: '.strtoupper($b->locale),
            '📣 Источник: '.$e($this->source($b)),
            '🕐 Получено: '.$b->created_at->timezone(config('app.timezone'))->format('d.m.Y H:i').' (Ташкент)',
            '',
            '<b>Статус:</b> '.$b->status->emoji().' '.$b->status->label(),
        ];

        $last = $b->statusHistory()->where('actor_type', '!=', 'system')->first();
        if ($last) {
            $lines[] = '<i>Изменил: '.$e($last->actor_name ?? $last->actor_type).', '.$last->created_at->timezone(config('app.timezone'))->format('d.m.Y H:i').'</i>';
        }

        return implode("\n", $lines);
    }

    public function bookingKeyboard(Booking $b): array
    {
        $buttons = collect($b->status->transitions())
            ->map(fn (BookingStatus $s) => ['text' => $s->emoji().' '.$s->actionLabel(), 'callback_data' => "b:{$b->id}:{$s->value}"])
            ->values()->all();

        return $buttons ? [$buttons] : [];
    }

    public function review(Review $r): string
    {
        $e = [TelegramClient::class, 'escape'];
        $lines = [
            "⭐ <b>IZUMRUD — Новый отзыв #{$r->id}</b>",
            '',
            '👤 Имя: '.$e($r->name),
            '⭐ Оценка: '.str_repeat('★', $r->rating).str_repeat('☆', 5 - $r->rating)." ({$r->rating}/5)",
            '📅 Дата визита: '.($r->visit_date?->format('d.m.Y') ?? '—'),
            '📱 Телефон: '.($r->phone ? $e(Phone::format($r->phone)) : '—'),
            '🔒 Показывать маску номера: '.($r->show_masked_phone ? 'да' : 'нет'),
            '🌐 Язык: '.strtoupper($r->locale),
            '',
            '💬 '.$e($r->review_text),
            '',
            '<b>Статус:</b> '.$r->status->emoji().' '.$r->status->label(),
        ];

        return implode("\n", $lines);
    }

    public function reviewKeyboard(Review $r): array
    {
        return match ($r->status) {
            ReviewStatus::Pending => [[
                ['text' => '✅ Опубликовать', 'callback_data' => "r:{$r->id}:published"],
                ['text' => '❌ Отклонить', 'callback_data' => "r:{$r->id}:rejected"],
            ]],
            ReviewStatus::Published => [[['text' => '❌ Снять с публикации', 'callback_data' => "r:{$r->id}:rejected"]]],
            ReviewStatus::Rejected => [[['text' => '✅ Опубликовать', 'callback_data' => "r:{$r->id}:published"]]],
        };
    }

    private function source(Booking $b): string
    {
        $parts = array_filter([$b->utm_source, $b->utm_medium, $b->utm_campaign]);

        return $parts ? implode(' / ', $parts) : $b->source;
    }
}
