<?php

namespace App\Http\Controllers;

use App\Models\BoardGame;
use App\Models\GalleryImage;
use App\Models\Review;
use App\Services\InstagramService;
use App\Services\TelegramChannelService;
use Illuminate\View\View;

class SiteController extends Controller
{
    public function home(InstagramService $instagram, TelegramChannelService $telegram): View
    {
        $locale = app()->getLocale();

        $reviews = Review::published()->orderByDesc('published_at')->orderByDesc('id')
            ->paginate((int) config('izumrud.reviews.per_page'));

        return view('site.home', [
            'locale' => $locale,
            'gallery' => GalleryImage::active()->get(),
            'games' => BoardGame::active()->get(),
            'reviews' => $reviews,
            'instagramPosts' => $instagram->posts(),
            'telegramFeed' => $telegram->feed(),
        ]);
    }

    public function privacy(): View
    {
        return view('site.privacy');
    }

    public function rules(): View
    {
        return view('site.rules');
    }
}
