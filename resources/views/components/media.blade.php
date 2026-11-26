@props(['src' => null, 'alt' => '', 'icon' => 'camera', 'label' => null, 'class' => '', 'imgClass' => '', 'sizes' => '(min-width: 1024px) 50vw, 100vw', 'eager' => false])
{{-- Реальное фото из конфигурации или аккуратная заглушка (чужие фото не используются). --}}
<div {{ $attributes->merge(['class' => 'media-frame '.$class]) }}>
    @if ($src)
        <img src="{{ $src }}" alt="{{ $alt }}" sizes="{{ $sizes }}" class="absolute inset-0 size-full object-cover {{ $imgClass }}" loading="{{ $eager ? 'eager' : 'lazy' }}" decoding="async">
    @else
        <div class="media-placeholder" role="img" aria-label="{{ $alt }}">
            <x-icon :name="$icon" class="size-10" />
            @if ($label)<span>{{ $label }}</span>@endif
        </div>
    @endif
</div>
