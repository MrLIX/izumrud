@extends('admin.layout')
@section('title', 'Отзывы')
@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-2xl font-semibold text-emerald">Отзывы</h1>
        <a href="{{ route('admin.reviews.create') }}" class="a-btn">+ Добавить реальный отзыв</a>
    </div>
    <nav class="mt-4 flex flex-wrap gap-2 text-sm">
        <a href="{{ route('admin.reviews.index') }}" class="{{ ! $status ? 'a-btn' : 'a-btn-light' }}">Все</a>
        @foreach (\App\Enums\ReviewStatus::cases() as $s)
            <a href="{{ route('admin.reviews.index', ['status' => $s->value]) }}" class="{{ $status === $s ? 'a-btn' : 'a-btn-light' }}">{{ $s->label() }} ({{ $counts[$s->value] ?? 0 }})</a>
        @endforeach
    </nav>
    <div class="mt-6 space-y-4">
        @forelse ($reviews as $r)
            <article class="a-card">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="font-semibold text-emerald">#{{ $r->id }} · {{ $r->displayName() }}@if ($r->phone_display) · {{ $r->phone_display }}@endif · {{ str_repeat('★', $r->rating) }}{{ str_repeat('☆', 5 - $r->rating) }}
                            @if ($r->is_verified)<span class="a-badge bg-sage/15 text-sage">Подтвержденный гость</span>@endif</p>
                        <p class="mt-1 text-xs text-ink/55">{{ $r->status->emoji() }} {{ $r->status->label() }} · визит {{ $r->visit_date?->format('d.m.Y') ?? '—' }} · {{ strtoupper($r->locale) }} ·
                            тел. {{ $r->phone ? \App\Support\Phone::format($r->phone) : '—' }} {{ $r->show_masked_phone ? '(маска разрешена)' : '' }} · создан {{ $r->created_at->timezone(config('app.timezone'))->format('d.m.Y H:i') }}</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @if ($r->status !== \App\Enums\ReviewStatus::Published)
                            <form method="POST" action="{{ route('admin.reviews.status', $r) }}">@csrf<input type="hidden" name="status" value="published"><button class="a-btn">Опубликовать</button></form>
                        @endif
                        @if ($r->status !== \App\Enums\ReviewStatus::Rejected)
                            <form method="POST" action="{{ route('admin.reviews.status', $r) }}">@csrf<input type="hidden" name="status" value="rejected"><button class="a-btn-light">Отклонить</button></form>
                        @endif
                        <a href="{{ route('admin.reviews.edit', $r) }}" class="a-btn-light">Изменить</a>
                    </div>
                </div>
                <p class="mt-3 whitespace-pre-line text-sm">{{ $r->review_text }}</p>
            </article>
        @empty
            <p class="a-card text-center text-ink/50">Отзывов нет</p>
        @endforelse
    </div>
    <div class="mt-6">{{ $reviews->links() }}</div>
@endsection
