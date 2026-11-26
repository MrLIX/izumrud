<?php

namespace Tests\Feature;

use App\Services\TelegramChannelService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TelegramChannelFeedTest extends TestCase
{
    use RefreshDatabase;

    /** Упрощённая копия разметки t.me/s/<канал>: посты от старых к новым. */
    private function channelHtml(): string
    {
        return <<<'HTML'
<html><body>
<div class="tgme_channel_info">
  <div class="tgme_channel_info_header_title"><span dir="auto">Izumrud Oqtosh</span></div>
  <div class="tgme_channel_info_counters">
    <div class="tgme_channel_info_counter"><span class="counter_value">1.2K</span> <span class="counter_type">subscribers</span></div>
    <div class="tgme_channel_info_counter"><span class="counter_value">40</span> <span class="counter_type">photos</span></div>
  </div>
</div>
<div class="tgme_widget_message_wrap"><div class="tgme_widget_message js-widget_message" data-post="izumrud_test/10">
  <div class="tgme_widget_message_text js-message_text" dir="auto">Летний сезон<br/>открыт &amp; ждём вас</div>
  <span class="tgme_widget_message_views">320</span>
  <a class="tgme_widget_message_date"><time datetime="2026-07-01T10:00:00+00:00">Jul 1</time></a>
</div></div>
<div class="tgme_widget_message_wrap"><div class="tgme_widget_message js-widget_message" data-post="izumrud_test/11">
  <div class="tgme_widget_message_service">Channel photo updated</div>
</div></div>
<div class="tgme_widget_message_wrap"><div class="tgme_widget_message js-widget_message" data-post="izumrud_test/12">
  <a class="tgme_widget_message_photo_wrap" style="width:800px;background-image:url('https://cdn4.telesco.pe/file/photo12.jpg')"></a>
  <div class="tgme_widget_message_text js-message_text" dir="auto">Новогодние каникулы — бронируйте даты!</div>
  <span class="tgme_widget_message_views">1.1K</span>
  <a class="tgme_widget_message_date"><time datetime="2026-11-20T09:30:00+00:00">Nov 20</time></a>
</div></div>
</body></html>
HTML;
    }

    private function fakeTelegram(?string $second = null): void
    {
        $img = imagecreatetruecolor(40, 30);
        ob_start();
        imagejpeg($img);
        $jpeg = ob_get_clean();

        Http::fake([
            't.me/s/izumrud_test' => Http::sequence()->push($this->channelHtml())->push($second ?? $this->channelHtml()),
            'cdn4.telesco.pe/*' => Http::response($jpeg, 200, ['Content-Type' => 'image/jpeg']),
        ]);
    }

    public function test_parses_channel_posts_newest_first_and_skips_service_messages(): void
    {
        $data = app(TelegramChannelService::class)->parse($this->channelHtml(), 'izumrud_test');

        $this->assertSame('Izumrud Oqtosh', $data['channel']['title']);
        $this->assertSame('1.2K', $data['channel']['subscribers']);
        $this->assertSame(['izumrud_test/12', 'izumrud_test/10'], array_column($data['posts'], 'id'));
        $this->assertSame('https://cdn4.telesco.pe/file/photo12.jpg', $data['posts'][0]['image_url']);
        $this->assertSame("Летний сезон\nоткрыт & ждём вас", $data['posts'][1]['text']);
        $this->assertSame('https://t.me/izumrud_test/10', $data['posts'][1]['url']);
    }

    public function test_refresh_stores_previews_and_home_shows_posts(): void
    {
        Storage::fake(config('filesystems.media'));
        config(['izumrud.contacts.telegram_channel' => 'izumrud_test']);
        $this->fakeTelegram();

        $this->artisan('telegram:channel-refresh')->expectsOutput('Сохранено постов: 2')->assertSuccessful();
        Storage::disk(config('filesystems.media'))->assertExists('telegram/izumrud-telegram-izumrud_test-12.webp');

        $this->get('/ru')->assertOk()
            ->assertSee('Новогодние каникулы — бронируйте даты!')
            ->assertSee('Подписчики: 1.2K')
            ->assertSee('https://t.me/izumrud_test/12', false)
            ->assertSee('https://t.me/izumrud_test', false);
    }

    public function test_failed_refresh_keeps_previous_posts(): void
    {
        Storage::fake(config('filesystems.media'));
        config(['izumrud.contacts.telegram_channel' => 'izumrud_test']);
        // Второй ответ — как у личного аккаунта: страница контакта без постов.
        $this->fakeTelegram('<html>Send Message</html>');
        app(TelegramChannelService::class)->refresh();

        $this->assertSame(-1, app(TelegramChannelService::class)->refresh());
        $this->assertCount(2, Cache::get(TelegramChannelService::CACHE_KEY)['posts']);
    }

    public function test_without_channel_shows_contact_card_instagram_and_map(): void
    {
        config(['izumrud.contacts.telegram_channel' => null, 'izumrud.yandex_maps.api_key' => null]);

        $this->get('/ru')->assertOk()
            ->assertSee('Написать в Telegram')
            ->assertSee('https://www.instagram.com/izumrud_oqtosh/', false)
            ->assertSee('@izumrud_oqtosh')
            ->assertSee('map-widget/v1/?ll=69.761745,41.609184', false)
            ->assertSee('https://yandex.uz/maps/-/CXg6FBlH', false);
    }
}
