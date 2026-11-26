{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1" xmlns:video="http://www.google.com/schemas/sitemap-video/1.1">
@foreach ($pages as $name => $priority)
@foreach ($locales as $locale)
    <url>
        <loc>{{ route($name, ['locale' => $locale]) }}</loc>
@foreach ($locales as $alt)
        <xhtml:link rel="alternate" hreflang="{{ config("izumrud.locale_meta.$alt.html") }}" href="{{ route($name, ['locale' => $alt]) }}"/>
@endforeach
@if ($name === 'site.home')
        <xhtml:link rel="alternate" hreflang="x-default" href="{{ url('/') }}"/>
@endif
        <lastmod>{{ $lastmod }}</lastmod>
        <priority>{{ $priority }}</priority>
@if ($name === 'site.home')
@foreach ($images as $slug)
        <image:image><image:loc>{{ asset("media/photos/{$slug}-1600.webp") }}</image:loc></image:image>
@endforeach
@foreach ($videos as $v)
        <video:video>
            <video:thumbnail_loc>{{ asset($v['poster']) }}</video:thumbnail_loc>
            <video:title>{{ trans('site.gallery.videos.'.$v['slug'], [], $locale) }} — {{ trans('site.schema.alt_suffix', [], $locale) }}</video:title>
            <video:description>{{ trans('site.schema.video_desc', [], $locale) }}</video:description>
            <video:content_loc>{{ asset($v['src']) }}</video:content_loc>
        </video:video>
@endforeach
@endif
    </url>
@endforeach
@endforeach
</urlset>
