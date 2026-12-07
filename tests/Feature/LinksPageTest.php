<?php

namespace Tests\Feature;

use Tests\TestCase;

class LinksPageTest extends TestCase
{
    public function test_links_page_lists_every_contact_in_order(): void
    {
        $this->get('/ru/links')->assertOk()->assertSeeInOrder([
            'href="'.url('/ru').'"',
            'href="tel:+998901434774"',
            'href="https://t.me/izumrud_oqtosh"',
            'href="https://www.instagram.com/izumrud_oqtosh/"',
            'href="https://t.me/izumrud_oqtosh_dacha"',
            'href="https://yandex.uz/maps/-/CXg6FBlH"',
            'href="https://maps.app.goo.gl/Y6hXghKQo5j5MHXe6"',
            'href="https://bronla.uz/house/izumrud-oqtosh"',
        ], false)->assertSee('Позвонить для брони')->assertSee('+998 90 143 47 74');
    }

    public function test_short_links_url_opens_without_redirect_in_visitor_language(): void
    {
        $this->withHeader('CF-IPCountry', 'UZ')->get('/links')->assertOk()
            ->assertSee('<html lang="uz"', false)->assertSee('Bizning sayt')->assertSee('href="'.url('/uz').'"', false);

        $this->withHeader('CF-IPCountry', 'KZ')->get('/links')->assertOk()->assertSee('Наш сайт');
        $this->withHeader('CF-IPCountry', 'DE')->get('/links')->assertOk()->assertSee('Our website');
    }

    public function test_link_without_address_is_hidden(): void
    {
        config(['izumrud.contacts.bronla_url' => null]);

        $this->get('/ru/links')->assertOk()->assertDontSee('Bronla.uz')->assertSee('Google Maps');
    }
}
