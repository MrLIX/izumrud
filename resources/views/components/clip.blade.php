@props(['slug', 'alt' => '', 'class' => ''])
{{-- Короткий видеоклип из public/media/videos: играет сам без звука, только пока виден на экране --}}
<div {{ $attributes->merge(['class' => 'media-frame '.$class]) }}>
    <video class="absolute inset-0 size-full object-cover" muted loop playsinline preload="none" disablepictureinpicture
           poster="{{ asset("media/videos/{$slug}-poster.webp") }}" data-autoplay data-src="{{ asset("media/videos/{$slug}.mp4") }}"
           aria-label="{{ $alt }}"></video>
    <span class="pointer-events-none absolute left-3 top-3 inline-flex items-center gap-1.5 rounded-full bg-forest/60 px-2.5 py-1 text-[0.7rem] font-bold uppercase tracking-[0.14em] text-cream backdrop-blur-sm">
        <x-icon name="play" class="size-3" />{{ __('site.gallery.video_badge') }}
    </span>
</div>
