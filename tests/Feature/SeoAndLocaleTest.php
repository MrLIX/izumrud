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
            'uz' => 'Oqtoshda oilaviy dacha va basseyn — Izumrud',
            'ru' => 'Дача в Акташе с бассейном — Izumrud | Семейный отдых',
            'en' => 'Family Country House with Pools in Oqtosh — Izumrud',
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
        $this->get('/en')->assertSee('Family country house with pools in Oqtosh')->assertSee('Walk through Izumrud, zone by zone');
    }

    public function test_new_year_theme_shows_festive_content(): void
    {
        config(['izumrud.season.new_year' => true]);

        $html = $this->get('/ru')->assertOk()->getContent();
        $this->assertStringContainsString('<title>'.e('Дача на Новый год в Акташе с бассейном — Izumrud').'</title>', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('Встречайте Новый год всей семьёй в Акташе', $html);
        $this->assertStringContainsString('id="new-year"', $html);
        $this->assertStringContainsString('Чистый воздух Куёш', $html);
        $this->assertStringContainsString('"holidays":["', $html);

        // Узбекская версия — даты латиницей.
        $this->get('/uz')->assertOk()->assertSee('28-dekabr')->assertDontSee('декабр');

        config(['izumrud.season.new_year' => false]);
        $this->get('/ru')->assertOk()->assertDontSee('id="new-year"', false)->assertSee('Чистый воздух Куёш');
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
        foreach (['/uz', '/ru', '/en', '/ru/rules', '/en/privacy'] as $path) {
            $this->assertStringContainsString('<loc>'.url($path).'</loc>', $xml);
        }
        $this->assertStringNotContainsString('/admin', $xml);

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
