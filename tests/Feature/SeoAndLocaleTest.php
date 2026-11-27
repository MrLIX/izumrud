<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoAndLocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_locale_has_own_indexable_page_with_hreflang_and_canonical(): void
    {
        config(['izumrud.season.new_year' => false]);
        $titles = [
            'uz' => 'Oqtosh dacha — basseynli oilaviy dacha | Izumrud',
            'ru' => 'Дача в Акташе (Октош) для семьи с бассейном — Izumrud',
            'en' => 'Family dacha in Oqtosh (Aktash) with pools — Izumrud',
        ];
        foreach ($titles as $locale => $title) {
            $html = $this->get("/$locale")->assertOk()->getContent();
            $this->assertStringContainsString("<html lang=\"$locale\"", $html);
            $this->assertStringContainsString('<title>'.e($title).'</title>', $html);
            $this->assertStringContainsString('<link rel="canonical" href="'.url("/$locale").'">', $html);
            foreach (['uz', 'ru', 'en'] as $alt) {
                $this->assertStringContainsString('hreflang="'.$alt.'" href="'.url("/$alt").'"', $html);
            }
            $this->assertStringContainsString('hreflang="x-default"', $html);
            $this->assertSame(1, substr_count($html, '<h1'));
            $this->assertStringContainsString('application/ld+json', $html);
        }
    }

    public function test_core_content_is_server_rendered(): void
    {
        config(['izumrud.season.new_year' => false]);
        $this->get('/ru')
            ->assertSee('Семейная дача с бассейном в Акташе')
            ->assertSee('Забронировать отдых')
            ->assertSee('Можно ли курить внутри дома?')
            ->assertSee('Мы принимаем только семьи.', false)
            ->assertSee('tel:+998901434774', false)
            ->assertSee('https://t.me/izumrud_oqtosh', false);
        $this->get('/en')->assertSee('Family country house with pools in Oqtosh')->assertSee('The Izumrud dacha inside and out, zone by zone');
    }

    public function test_new_year_theme_shows_festive_content(): void
    {
        config(['izumrud.season.new_year' => true]);

        $html = $this->get('/ru')->assertOk()->getContent();
        $this->assertStringContainsString('<title>'.e('Дача в Акташе (Октош) на Новый год для семьи — Izumrud').'</title>', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('Семейная дача в Акташе на Новый год', $html);
        $this->assertStringContainsString('id="new-year"', $html);
        $this->assertStringContainsString('Чистый воздух Куёш', $html);
        $this->assertStringContainsString('"holidays":["', $html);

        // Узбекская версия — даты латиницей.
        $this->get('/uz')->assertOk()->assertSee('28-dekabr')->assertDontSee('декабр');

        config(['izumrud.season.new_year' => false]);
        $this->get('/ru')->assertOk()->assertDontSee('id="new-year"', false)->assertSee('Чистый воздух Куёш');
    }

    public function test_structured_data_describes_the_dacha(): void
    {
        foreach (['ru', 'uz', 'en'] as $locale) {
            $html = $this->get("/$locale")->assertOk()->getContent();
            $this->assertSame(1, preg_match('#<script type="application/ld\+json">(.+?)</script>#s', $html, $m));
            $data = json_decode($m[1], true, 512, JSON_THROW_ON_ERROR);
            $byType = collect($data['@graph'])->keyBy('@type');

            $lodging = $byType['LodgingBusiness'];
            $this->assertSame(41.609184, $lodging['geo']['latitude']);
            $this->assertSame('UZ', $lodging['address']['addressCountry']);
            $this->assertSame(3, $lodging['containsPlace']['numberOfBedrooms']);
            $this->assertSame(12, $lodging['containsPlace']['occupancy']['maxValue']);
            $this->assertNotEmpty($lodging['image']);
            $this->assertContains('https://t.me/izumrud_oqtosh_dacha', $lodging['sameAs']);
            // Оценок от гостей нет — рейтинг в разметку не попадает.
            $this->assertArrayNotHasKey('aggregateRating', $lodging);

            // Вопросы в разметке совпадают с видимыми на странице.
            $faq = $byType['FAQPage']['mainEntity'];
            $this->assertCount(count(__('site.faq.items', [], $locale)), $faq);
            $this->assertStringContainsString(e($faq[0]['name']), $html);

            // На праздники главное видео — новогоднее.
            $this->assertSame('PT18S', $byType['VideoObject']['duration']);
            $this->assertStringEndsWith('media/videos/new-year.mp4', $byType['VideoObject']['contentUrl']);
            $this->assertArrayHasKey('WebPage', $byType);
        }

        // Ключевые слова, по которым ищут дачу.
        $this->get('/ru')->assertSee('Октош')->assertSee('Дача для семьи в Акташе (Октош)')->assertSee('geo.position', false);
        $this->get('/uz')->assertSee('Oqtoshdagi oilaviy dacha')->assertDontSee('dala hovli');
        $this->get('/ru/rules')->assertOk()->assertSee('BreadcrumbList', false);
    }

    public function test_root_redirects_by_country(): void
    {
        $this->get('/', ['CF-IPCountry' => 'UZ'])->assertRedirect(url('/uz'));
        $this->get('/', ['CF-IPCountry' => 'KZ'])->assertRedirect(url('/ru'));
        $this->get('/', ['CF-IPCountry' => 'RU'])->assertRedirect(url('/ru'));
        $this->get('/', ['CF-IPCountry' => 'DE'])->assertRedirect(url('/en'));
        $this->get('/', ['CF-IPCountry' => 'US'])->assertRedirect(url('/en'));
        $this->get('/', ['CF-IPCountry' => 'NG'])->assertRedirect(url('/en'));
    }

    public function test_explicit_choice_wins_and_fallbacks(): void
    {
        $this->withUnencryptedCookie('locale', 'en')->get('/', ['CF-IPCountry' => 'UZ'])->assertRedirect(url('/en'));
        $this->withUnencryptedCookie('locale', 'xx')->get('/', ['Accept-Language' => 'ru-RU,ru;q=0.9'])->assertRedirect(url('/ru'));
        $this->get('/', ['Accept-Language' => 'uz'])->assertRedirect(url('/uz'));
        $this->get('/', ['Accept-Language' => ''])->assertRedirect(url('/uz'));
    }

    public function test_sitemap_robots_and_404(): void
    {
        $xml = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->getContent();
        $this->assertNotFalse(simplexml_load_string($xml));
        $this->assertStringContainsString('<image:loc>'.asset('media/photos/summer-pool-1600.webp').'</image:loc>', $xml);
        $this->assertStringContainsString('<image:loc>'.asset('media/photos/ny-yelka-1600.webp').'</image:loc>', $xml);
        // На праздники вместо видеоэкскурсии — новогоднее видео.
        $this->assertStringContainsString('<video:content_loc>'.asset('media/videos/new-year.mp4').'</video:content_loc>', $xml);
        $this->assertStringNotContainsString('tour-1920.mp4', $xml);
        $this->assertStringContainsString('<lastmod>', $xml);
        foreach (['/uz', '/ru', '/en', '/ru/rules', '/en/privacy'] as $path) {
            $this->assertStringContainsString('<loc>'.url($path).'</loc>', $xml);
        }
        $this->assertStringNotContainsString('/admin', $xml);

        // После праздников новогодние фото и видео пропадают из карты сайта.
        config(['izumrud.season.new_year' => false]);
        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();
        $this->assertStringNotContainsString('ny-yelka', $xml);
        $this->assertStringNotContainsString('new-year.mp4', $xml);
        $this->assertStringContainsString('summer-pool-1600.webp', $xml);
        $this->assertStringContainsString('tour-1920.mp4', $xml);

        $this->get('/robots.txt')->assertOk();
        $this->get('/de')->assertNotFound();
        $this->get('/ru/unknown-page')->assertNotFound()->assertSee('Страница не найдена');
    }

    public function test_admin_and_api_are_noindex(): void
    {
        $this->get('/admin/login')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->getJson('/api/reviews')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }
}
