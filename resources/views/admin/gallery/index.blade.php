@extends('admin.layout')
@section('title', 'Галерея')
@section('content')
    <h1 class="text-2xl font-semibold text-emerald">Галерея</h1>
    <p class="mt-1 text-sm text-ink/60">Только реальные фотографии Izumrud. JPG/PNG/WebP до {{ round(config('izumrud.gallery.max_upload_kb') / 1024) }} МБ, от 600×400. Файлы перекодируются в WebP ({{ implode(', ', config('izumrud.gallery.widths')) }} px), метаданные удаляются. На главной показываются первые {{ config('izumrud.gallery.home_limit') }}.</p>
    <form method="POST" action="{{ route('admin.gallery.store') }}" enctype="multipart/form-data" class="a-card mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        @csrf
        <div class="lg:col-span-1"><label class="a-label">Фото</label><input type="file" name="image" accept="image/jpeg,image/png,image/webp" required class="text-sm"></div>
        <div><label class="a-label">Категория</label><select name="category" class="a-input">@foreach (config('izumrud.gallery.categories') as $c)<option value="{{ $c }}">{{ __("site.gallery.categories.$c", [], 'ru') }}</option>@endforeach</select></div>
        <div><label class="a-label">Alt UZ</label><input name="alt_uz" class="a-input" required maxlength="255" value="{{ old('alt_uz') }}"></div>
        <div><label class="a-label">Alt RU</label><input name="alt_ru" class="a-input" required maxlength="255" value="{{ old('alt_ru') }}"></div>
        <div><label class="a-label">Alt EN</label><input name="alt_en" class="a-input" maxlength="255" value="{{ old('alt_en') }}"></div>
        <div class="lg:col-span-5"><button class="a-btn">Загрузить</button></div>
    </form>
    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($images as $img)
            <div class="a-card {{ $img->is_active ? '' : 'opacity-60' }}">
                <img src="{{ $img->imageUrl() }}" alt="{{ $img->alt_ru }}" class="aspect-[4/3] w-full rounded-xl object-cover" loading="lazy">
                <form method="POST" action="{{ route('admin.gallery.update', $img) }}" class="mt-3 grid gap-2">
                    @csrf @method('PUT')
                    <select name="category" class="a-input">@foreach (config('izumrud.gallery.categories') as $c)<option value="{{ $c }}" @selected($img->category === $c)>{{ __("site.gallery.categories.$c", [], 'ru') }}</option>@endforeach</select>
                    <input name="alt_uz" class="a-input" value="{{ $img->alt_uz }}" placeholder="Alt UZ" required>
                    <input name="alt_ru" class="a-input" value="{{ $img->alt_ru }}" placeholder="Alt RU" required>
                    <input name="alt_en" class="a-input" value="{{ $img->alt_en }}" placeholder="Alt EN">
                    <div class="flex items-center gap-3"><label class="a-label !mb-0">Порядок</label><input type="number" name="sort_order" class="a-input w-24" value="{{ $img->sort_order }}">
                        <label class="flex items-center gap-1 text-sm"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked($img->is_active)> Показывать</label></div>
                    <button class="a-btn-light">Сохранить</button>
                </form>
                <div class="mt-2 flex gap-2">
                    <form method="POST" action="{{ route('admin.gallery.move', $img) }}">@csrf<input type="hidden" name="direction" value="up"><button class="a-btn-light" title="Выше">↑</button></form>
                    <form method="POST" action="{{ route('admin.gallery.move', $img) }}">@csrf<input type="hidden" name="direction" value="down"><button class="a-btn-light" title="Ниже">↓</button></form>
                    <form method="POST" action="{{ route('admin.gallery.destroy', $img) }}" class="ml-auto" onsubmit="return confirm('Удалить фото?')">@csrf @method('DELETE')<button class="a-btn-danger">Удалить</button></form>
                </div>
            </div>
        @empty
            <p class="a-card text-ink/50 sm:col-span-3">Фотографий пока нет.</p>
        @endforelse
    </div>
@endsection
