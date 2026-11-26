@extends('admin.layout')
@section('title', 'Заявки')
@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-2xl font-semibold text-emerald">Заявки на бронирование</h1>
        <nav class="flex flex-wrap gap-2 text-sm">
            <a href="{{ route('admin.bookings.index') }}" class="{{ ! $status ? 'a-btn' : 'a-btn-light' }}">Все</a>
            @foreach (\App\Enums\BookingStatus::cases() as $s)
                <a href="{{ route('admin.bookings.index', ['status' => $s->value]) }}" class="{{ $status === $s ? 'a-btn' : 'a-btn-light' }}">{{ $s->label() }}</a>
            @endforeach
        </nav>
    </div>
    <p class="mt-2 text-sm text-ink/60">Основная обработка — в Telegram. Здесь — просмотр и резервное управление статусами.</p>
    @include('admin.bookings.table')
    <div class="mt-6">{{ $bookings->links() }}</div>
@endsection
