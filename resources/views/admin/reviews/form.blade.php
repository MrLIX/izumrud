@extends('admin.layout')
@section('title', $review->exists ? 'Отзыв #'.$review->id : 'Новый отзыв')
@section('content')
    <a href="{{ route('admin.reviews.index') }}" class="text-sm text-ink/60">← Все отзывы</a>
    <h1 class="mt-2 text-2xl font-semibold text-emerald">{{ $review->exists ? 'Отзыв #'.$review->id : 'Добавить реальный отзыв' }}</h1>
    @unless ($review->exists)<p class="mt-1 text-sm text-ink/60">Только настоящие отзывы гостей (например, полученные в Telegram). Не добавляйте вымышленные.</p>@endunless
    <form method="POST" action="{{ $review->exists ? route('admin.reviews.update', $review) : route('admin.reviews.store') }}" class="a-card mt-6 grid gap-4 sm:grid-cols-2">
        @csrf @if ($review->exists) @method('PUT') @endif
        <div><label class="a-label">Имя</label><input name="name" class="a-input" value="{{ old('name', $review->name) }}" required maxlength="80"></div>
        <div><label class="a-label">Телефон (не публикуется)</label><input name="phone" class="a-input" value="{{ old('phone', $review->phone) }}"></div>
        <div><label class="a-label">Оценка</label>
            <select name="rating" class="a-input">@for ($i = 5; $i >= 1; $i--)<option value="{{ $i }}" @selected(old('rating', $review->rating) == $i)>{{ $i }}</option>@endfor</select></div>
        <div><label class="a-label">Дата посещения</label><input type="date" name="visit_date" class="a-input" value="{{ old('visit_date', $review->visit_date?->toDateString()) }}"></div>
        <div><label class="a-label">Язык отзыва</label>
            <select name="locale" class="a-input">@foreach (config('izumrud.locales') as $l)<option value="{{ $l }}" @selected(old('locale', $review->locale) === $l)>{{ strtoupper($l) }}</option>@endforeach</select></div>
        <div><label class="a-label">Статус</label>
            <select name="status" class="a-input">@foreach (\App\Enums\ReviewStatus::cases() as $s)<option value="{{ $s->value }}" @selected(old('status', $review->status?->value) === $s->value)>{{ $s->label() }}</option>@endforeach</select></div>
        <div class="sm:col-span-2"><label class="a-label">Текст</label><textarea name="review_text" rows="6" class="a-input" required>{{ old('review_text', $review->review_text) }}</textarea></div>
        <label class="flex items-center gap-2 text-sm"><input type="hidden" name="is_verified" value="0"><input type="checkbox" name="is_verified" value="1" @checked(old('is_verified', $review->is_verified))> Подтвержденный гость (проживание проверено)</label>
        <label class="flex items-center gap-2 text-sm"><input type="hidden" name="show_masked_phone" value="0"><input type="checkbox" name="show_masked_phone" value="1" @checked(old('show_masked_phone', $review->show_masked_phone))> Гость согласился на показ маски номера</label>
        <div class="flex gap-3 sm:col-span-2"><button class="a-btn">Сохранить</button></div>
    </form>
    @if ($review->exists)
        <form method="POST" action="{{ route('admin.reviews.destroy', $review) }}" class="mt-4" onsubmit="return confirm('Удалить отзыв безвозвратно?')">@csrf @method('DELETE')<button class="a-btn-danger">Удалить отзыв</button></form>
        <div class="a-card mt-6 text-sm"><p class="a-label">Журнал статусов</p>
            @foreach ($review->statusHistory as $h)<p>{{ $h->created_at->timezone(config('app.timezone'))->format('d.m.Y H:i') }} — {{ $h->from_status ?? '∅' }} → <b>{{ $h->to_status }}</b> · {{ $h->actor_type }}{{ $h->actor_name ? ': '.$h->actor_name : '' }}</p>@endforeach
        </div>
    @endif
@endsection
