@php
    use App\Support\Site;
    $locale = app()->getLocale();
    $coords = Site::coordinates();
    $address = array_filter([
        '@type' => 'PostalAddress',
        'streetAddress' => Site::address($locale),
        'addressLocality' => 'Oqtosh',
        'addressRegion' => 'Toshkent viloyati',
        'addressCountry' => 'UZ',
    ]);
    $image = Site::media(config('izumrud.media.og_image')) ?? Site::media(config('izumrud.media.hero.photo'));
    $amenities = ['Outdoor pool', 'Indoor pool', 'Sauna', 'Wi-Fi', 'Air conditioning', 'Underfloor heating', 'Barbecue', 'Children’s playground', 'Game console', 'Karaoke'];
    $graph = [
        '@context' => 'https://schema.org',
        '@graph' => [
            array_filter([
                '@type' => 'LodgingBusiness',
                '@id' => url('/').'#lodging',
                'name' => 'Izumrud',
                'alternateName' => 'Изумруд',
                'description' => __('site.meta.description'),
                'url' => route('site.home'),
                'telephone' => Site::phone(),
                'image' => $image,
                'address' => $address,
                'geo' => $coords ? ['@type' => 'GeoCoordinates', 'latitude' => $coords['lat'], 'longitude' => $coords['lon']] : null,
                'numberOfRooms' => config('izumrud.property.bedrooms'),
                'maximumAttendeeCapacity' => config('izumrud.property.max_guests'),
                'smokingAllowed' => false,
                'amenityFeature' => collect($amenities)->map(fn ($a) => ['@type' => 'LocationFeatureSpecification', 'name' => $a, 'value' => true])->all(),
                'sameAs' => array_values(array_filter([Site::telegramUrl(), Site::instagramUrl()])),
                'inLanguage' => config("izumrud.locale_meta.$locale.html"),
            ]),
            [
                '@type' => 'WebSite',
                '@id' => url('/').'#website',
                'name' => 'Izumrud',
                'url' => url('/'),
                'inLanguage' => collect(Site::locales())->map(fn ($l) => config("izumrud.locale_meta.$l.html"))->all(),
                'publisher' => ['@id' => url('/').'#lodging'],
            ],
        ],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($graph, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
