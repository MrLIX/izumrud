@extends('admin.layout')
@section('title', 'Настольные игры')
@section('content')
    <div class="flex items-center justify-between gap-4">
        <h1 class="text-2xl font-semibold text-emerald">Настольные игры</h1>
        <a href="{{ route('admin.games.create') }}" class="a-btn">+ Добавить игру</a>
    </div>
    <div class="mt-6 overflow-x-auto rounded-2xl bg-white ring-1 ring-emerald/10">
        <table class="a-table w-full">
            <thead><tr><th>Фото</th><th>Название</th><th>Категории</th><th>Игроки</th><th>Порядок</th><th></th></tr></thead>
            <tbody>
            @foreach ($games as $g)
                <tr class="{{ $g->is_active ? '' : 'opacity-50' }}">
                    <td>@if ($g->imageUrl())<img src="{{ $g->imageUrl() }}" class="size-14 rounded-lg object-cover" alt="">@else<span class="text-xs text-red-800">нет фото</span>@endif</td>
                    <td><b>{{ $g->name_ru }}</b><br><span class="text-ink/60">{{ $g->name_uz }}{{ $g->name_en ? ' / '.$g->name_en : '' }}</span></td>
                    <td>{{ collect($g->categories())->map(fn ($c) => __("site.board_games.categories.$c", [], 'ru'))->implode(', ') }}</td>
                    <td>{{ $g->players() ?? '—' }}</td>
                    <td>{{ $g->sort_order }}</td>
                    <td class="whitespace-nowrap"><a href="{{ route('admin.games.edit', $g) }}" class="text-emerald underline">Изменить</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endsection
