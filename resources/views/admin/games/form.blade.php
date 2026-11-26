@extends('admin.layout')
@section('title', $game->exists ? $game->name_ru : 'Новая игра')
@section('content')
    <a href="{{ route('admin.games.index') }}" class="text-sm text-ink/60">← Все игры</a>
    <h1 class="mt-2 text-2xl font-semibold text-emerald">{{ $game->exists ? $game->name_ru : 'Новая игра' }}</h1>
    <form method="POST" enctype="multipart/form-data" action="{{ $game->exists ? route('admin.games.update', $game) : route('admin.games.store') }}" class="a-card mt-6 grid gap-4 sm:grid-cols-3">
        @csrf @if ($game->exists) @method('PUT') @endif
        @foreach (['uz' => 'UZ', 'ru' => 'RU', 'en' => 'EN'] as $l => $label)
            <div><label class="a-label">Название {{ $label }}</label><input name="name_{{ $l }}" class="a-input" value="{{ old("name_$l", $game->{"name_$l"}) }}" @required($l !== 'en') maxlength="120"></div>
        @endforeach
        @foreach (['uz' => 'UZ', 'ru' => 'RU', 'en' => 'EN'] as $l => $label)
            <div><label class="a-label">Описание {{ $label }} (необязательно)</label><textarea name="description_{{ $l }}" rows="3" class="a-input" maxlength="500">{{ old("description_$l", $game->{"description_$l"}) }}</textarea></div>
        @endforeach
        <div><label class="a-label">Основная категория</label>
            <select name="category" class="a-input">@foreach (config('izumrud.board_games.categories') as $c)<option value="{{ $c }}" @selected(old('category', $game->category) === $c)>{{ __("site.board_games.categories.$c", [], 'ru') }}</option>@endforeach</select></div>
        <div><p class="a-label">Доп. категории</p>
            @foreach (config('izumrud.board_games.categories') as $c)
                <label class="mr-3 inline-flex items-center gap-1 text-sm"><input type="checkbox" name="extra_categories[]" value="{{ $c }}" @checked(in_array($c, old('extra_categories', $game->extra_categories ?? [])))> {{ __("site.board_games.categories.$c", [], 'ru') }}</label>
            @endforeach
        </div>
        <div class="grid grid-cols-2 gap-2"><div><label class="a-label">Игроков от</label><input type="number" name="min_players" class="a-input" value="{{ old('min_players', $game->min_players) }}" min="1" max="50"></div>
            <div><label class="a-label">до</label><input type="number" name="max_players" class="a-input" value="{{ old('max_players', $game->max_players) }}" min="1" max="50"></div></div>
        <div><label class="a-label">Фото коробки/комплекта</label><input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="text-sm">
            @if ($game->imageUrl())<img src="{{ $game->imageUrl() }}" class="mt-2 size-24 rounded-lg object-cover" alt=""><label class="mt-1 flex items-center gap-1 text-sm"><input type="checkbox" name="remove_image" value="1"> удалить фото</label>@endif</div>
        <div><label class="a-label">Порядок</label><input type="number" name="sort_order" class="a-input" value="{{ old('sort_order', $game->sort_order) }}"></div>
        <label class="flex items-center gap-2 text-sm"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $game->is_active))> Показывать на сайте</label>
        <div class="sm:col-span-3"><button class="a-btn">Сохранить</button></div>
    </form>
    @if ($game->exists)
        <form method="POST" action="{{ route('admin.games.destroy', $game) }}" class="mt-4" onsubmit="return confirm('Удалить игру?')">@csrf @method('DELETE')<button class="a-btn-danger">Удалить</button></form>
    @endif
@endsection
