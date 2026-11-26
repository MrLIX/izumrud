@extends('admin.layout')
@section('title', 'Заявка #'.$booking->id)
@section('content')
    <a href="{{ route('admin.bookings.index') }}" class="text-sm text-ink/60">← Все заявки</a>
    <h1 class="mt-2 text-2xl font-semibold text-emerald">Заявка #{{ $booking->id }} · {{ $booking->status->emoji() }} {{ $booking->status->label() }}</h1>
    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <dl class="a-card grid grid-cols-[10rem_1fr] gap-y-2 text-sm">
            <dt class="text-ink/60">Имя</dt><dd>{{ $booking->name }}</dd>
            <dt class="text-ink/60">Телефон</dt><dd><a href="tel:{{ $booking->phone }}" class="text-emerald underline">{{ \App\Support\Phone::format($booking->phone) }}</a></dd>
            <dt class="text-ink/60">Заезд / выезд</dt><dd>{{ $booking->check_in->format('d.m.Y') }} — {{ $booking->check_out->format('d.m.Y') }} ({{ $booking->nights() }} ноч.)</dd>
            <dt class="text-ink/60">Язык</dt><dd>{{ strtoupper($booking->locale) }}</dd>
            <dt class="text-ink/60">Источник</dt><dd>{{ $booking->source }}</dd>
            <dt class="text-ink/60">UTM</dt><dd class="break-all">{{ collect($booking->only(['utm_source','utm_medium','utm_campaign','utm_content','utm_term']))->filter()->map(fn($v,$k)=>"$k=$v")->implode(', ') ?: '—' }}</dd>
            <dt class="text-ink/60">Реферер</dt><dd class="break-all">{{ $booking->referrer ?: '—' }}</dd>
            <dt class="text-ink/60">Согласие</dt><dd>{{ $booking->consent_at?->timezone(config('app.timezone'))->format('d.m.Y H:i') }}</dd>
            <dt class="text-ink/60">Telegram</dt><dd>{{ $booking->notification_status->label() }} (попыток: {{ $booking->notification_attempts }})</dd>
        </dl>
        <div class="space-y-4">
            <div class="a-card">
                <p class="a-label">Сменить статус</p>
                <div class="flex flex-wrap gap-2">
                    @foreach ($booking->status->transitions() as $to)
                        <form method="POST" action="{{ route('admin.bookings.status', $booking) }}">@csrf
                            <input type="hidden" name="status" value="{{ $to->value }}">
                            <button class="{{ $to === \App\Enums\BookingStatus::Rejected ? 'a-btn-danger' : 'a-btn' }}">{{ $to->emoji() }} {{ $to->actionLabel() }}</button>
                        </form>
                    @endforeach
                </div>
                @unless ($booking->telegram_message_id)
                    <form method="POST" action="{{ route('admin.bookings.resend', $booking) }}" class="mt-4">@csrf<button class="a-btn-light">Отправить уведомление в Telegram повторно</button></form>
                @endunless
            </div>
            <div class="a-card">
                <p class="a-label">Журнал статусов</p>
                <ul class="space-y-2 text-sm">
                    @foreach ($booking->statusHistory as $h)
                        <li>{{ $h->created_at->timezone(config('app.timezone'))->format('d.m.Y H:i') }} — {{ $h->from_status ?? '∅' }} → <b>{{ $h->to_status }}</b> · {{ $h->actor_type }}{{ $h->actor_name ? ': '.$h->actor_name : '' }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
@endsection
