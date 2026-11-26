{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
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
        <priority>{{ $priority }}</priority>
    </url>
@endforeach
@endforeach
</urlset>
