@props(['slug', 'alt' => '', 'class' => '', 'sizes' => '(min-width: 1024px) 40vw, 100vw'])
{{-- Фото дачи из public/media/photos: <slug>-800.webp и <slug>-1600.webp --}}
<div {{ $attributes->merge(['class' => 'media-frame '.$class]) }}>
    <img src="{{ asset("media/photos/{$slug}-1600.webp") }}"
         srcset="{{ asset("media/photos/{$slug}-800.webp") }} 800w, {{ asset("media/photos/{$slug}-1600.webp") }} 1600w"
         sizes="{{ $sizes }}" alt="{{ $alt }}{{ $alt !== '' ? ' — '.__('site.schema.alt_suffix') : '' }}" class="absolute inset-0 size-full object-cover" loading="lazy" decoding="async">
</div>
