@extends('admin.layout')
@section('title', 'Обзор')
@section('content')
    <h1 class="text-2xl font-semibold text-emerald">Обзор</h1>
    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <a href="{{ route('admin.bookings.index', ['status' => 'new']) }}" class="a-card hover:ring-emerald/30"><p class="text-sm text-ink/60">Новые заявки</p><p class="mt-1 text-3xl font-semibold text-emerald">{{ $newBookings }}</p></a>
        <a href="{{ route('admin.reviews.index', ['status' => 'pending']) }}" class="a-card hover:ring-emerald/30"><p class="text-sm text-ink/60">Отзывы на модерации</p><p class="mt-1 text-3xl font-semibold text-emerald">{{ $pendingReviews }}</p></a>
        <div class="a-card"><p class="text-sm text-ink/60">Недоставленные уведомления</p><p class="mt-1 text-3xl font-semibold {{ $failedNotifications ? 'text-red-800' : 'text-emerald' }}">{{ $failedNotifications }}</p></div>
        <div class="a-card"><p class="text-sm text-ink/60">Failed jobs</p><p class="mt-1 text-3xl font-semibold {{ $failedJobs ? 'text-red-800' : 'text-emerald' }}">{{ $failedJobs }}</p></div>
    </div>
    <div class="mt-6 grid gap-4 sm:grid-cols-2">
        <div class="a-card text-sm">Telegram-бот: <b class="{{ $telegramConfigured ? 'text-sage' : 'text-red-800' }}">{{ $telegramConfigured ? 'настроен' : 'не настроен (заявки сохраняются в БД)' }}</b></div>
        <div class="a-card text-sm">Instagram API: <b class="{{ $instagramConfigured ? 'text-sage' : 'text-ink/60' }}">{{ $instagramConfigured ? 'настроен' : 'не настроен' }}</b></div>
    </div>
    <h2 class="mt-10 text-lg font-semibold text-emerald">Последние заявки</h2>
    @include('admin.bookings.table', ['bookings' => $latest])
@endsection
